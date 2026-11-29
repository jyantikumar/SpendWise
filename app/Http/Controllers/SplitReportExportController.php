<?php

namespace App\Http\Controllers;

use App\Models\SplitEvent;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SplitReportExportController extends Controller
{
    /**
     * Export Event Summary report as PDF.
     */
    public function exportPdf(SplitEvent $splitEvent): StreamedResponse
    {
        // Dynamically elevate host execution constraints where permitted
        @ini_set('memory_limit', '256M');
        @ini_set('max_execution_time', '120');

        $reportData   =$this->buildReportData($splitEvent);$userCurrency = auth()->user()->currency ?? 'PHP';

        // Configure DomPDF options to prevent remote stream freezes on InfinityFree
        $pdf = Pdf::loadView('reports.split-event-summary', array_merge($reportData, [
            'currency' => $userCurrency,
        ]))
        ->setPaper('a4', 'portrait')
        ->setOptions([
            'isRemoteEnabled'      => false,
            'isHtml5ParserEnabled' => true,
            'isPhpEnabled'         => false,
            'defaultFont'          => 'sans-serif',
        ]);

        $filename = Str::slug($splitEvent->title) . '-summary.pdf';

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, $filename, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'              => 'no-cache',
        ]);
    }

    private function buildReportData(SplitEvent $splitEvent): array
    {
        $allExpenses = $splitEvent->expenses()->with(['shares'])->get();$splitEvent->load(['settlements']);

        $totalSpent                 = 0;
        $balances                   = [];$participantItemizedShares  = [];

        $addBalance = function (&$arr,$name, $amount) {$arr[$name] = ($arr[$name] ?? 0) +$amount;
        };

        foreach ($allExpenses as$expense) {
            $totalSpent +=$expense->amount;
            $addBalance($balances, $expense->paid_by,$expense->amount);

            $participantCount =$expense->shares->count();

            foreach ($expense->shares as$share) {
                $addBalance($balances, $share->participant_name, -$share->share_amount);

                $participantItemizedShares[$share->participant_name][] = [
                    'description'  => $expense->description,
                    'total_amount' => $expense->amount,
                    'split_count'  => $participantCount,
                    'share_amount' => $share->share_amount,
                ];
            }
        }

        foreach ($splitEvent->settlements as$settlement) {
            $addBalance($balances, $settlement->payer_name,$settlement->amount);
            $addBalance($balances, $settlement->payee_name, -$settlement->amount);
        }

        $debtors   = [];$creditors = [];
        foreach ($balances as $name =>$bal) {
            $rounded = round($bal, 2);
            if ($rounded < 0) {$debtors[$name] = abs($rounded);
            } elseif ($rounded > 0) {$creditors[$name] =$rounded;
            }
        }

        $debtBreakdown = [];
        foreach ($debtors as $debtor =>$debtAmount) {
            foreach ($creditors as $creditor =>$creditAmount) {
                if ($debtAmount <= 0) break;
                if ($creditAmount <= 0) continue;

                $settleAmount = min($debtAmount,$creditAmount);
                if ($settleAmount > 0) {$debtBreakdown[] = [
                        'from'   => $debtor,
                        'to'     => $creditor,
                        'amount' => $settleAmount,
                    ];
                    $debtors[$debtor]       -=$settleAmount;
                    $debtAmount             -=$settleAmount;
                    $creditors[$creditor]   -=$settleAmount;
                }
            }
        }

        return [
            'splitEvent'     => $splitEvent,
            'totalSpent'     => $totalSpent,
            'balances'       => $balances,
            'debtBreakdown'  => $debtBreakdown,
            'itemizedShares' => $participantItemizedShares,
        ];
    }
}