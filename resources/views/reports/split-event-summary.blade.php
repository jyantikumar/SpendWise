<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #18181b; font-size: 11px; line-height: 1.5; margin: 0; padding: 15px; }
        .header { border-bottom: 2px solid #27272a; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .meta { color: #515050; margin-top: 2px; font-size: 10px; }
        .stat-card { background: #f4f4f5; padding: 10px 12px; border-radius: 4px; margin-bottom: 16px; border: 1px solid #e4e4e7; }
        .stat-title { font-size: 9px; text-transform: uppercase; color: #71717a; font-weight: bold; }
        .stat-value { font-size: 16px; font-weight: bold; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th { background: #27272a; color: #ffffff; text-align: left; padding: 6px 8px; font-size: 9px; text-transform: uppercase; letter-spacing: 0.5px; }
        td { padding: 6px 8px; border-bottom: 1px solid #e4e4e7; font-size: 10px; }
        .text-right { text-align: right; }
        .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; margin-bottom: 6px; border-left: 3px solid #27272a; padding-left: 6px; }
    </style>
</head>
<body>

    <div class="header">
        <div class="title">{{ $splitEvent->title }}</div>
        <div class="meta">
            Event Date: {{ $splitEvent->event_date ? \Carbon\Carbon::parse($splitEvent->event_date)->format('M d, Y') : 'N/A' }} &bull; Generated via SpendWise
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-title">Total Event Spend</div>
        <div class="stat-value">{{ $currency }} {{ number_format($totalSpent, 2) }}</div>
    </div>

    <div class="section-title">Who Needs to Pay Whom</div>
    <table>
        <thead>
            <tr>
                <th>From</th>
                <th>To</th>
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($debtBreakdown as $debt)
            <tr>
                <td>{{ $debt['from'] }}</td>
                <td>{{ $debt['to'] }}</td>
                <td class="text-right">{{ $currency }} {{ number_format($debt['amount'], 2) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="3" style="text-align: center; color: #71717a;">All balances are fully settled.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Itemized Share Breakdown</div>
    <table>
        <thead>
            <tr>
                <th>Participant</th>
                <th>Description</th>
                <th class="text-right">Share Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($itemizedShares as $person => $shares)
                @foreach($shares as $item)
                <tr>
                    <td><strong>{{ $person }}</strong></td>
                    <td>{{ $item['description'] }} ({{ $currency }} {{ number_format($item['total_amount'], 2) }} &divide; {{ $item['split_count'] }})</td>
                    <td class="text-right">{{ $currency }} {{ number_format($item['share_amount'], 2) }}</td>
                </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>

</body>
</html>