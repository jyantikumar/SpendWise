// resources/js/Pages/Analysis/components/AnalysisHeatmap.jsx
import { useMemo } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

// Map the global filter type → heatmap display mode
function resolveMode(type) {
    if (type === 'income') return 'income';
    if (type === 'expense') return 'expense';
    return 'net';
}

function getValue(day, mode) {
    if (!day) return 0;
    if (mode === 'net')    return (day.income || 0) - (day.expense || 0);
    if (mode === 'income') return day.income || 0;
    return day.expense || 0;
}

function getColor(value, max, mode) {
    if (!value) return 'rgba(63,63,70,0.35)';
    const intensity = Math.min(1, Math.abs(value) / (max || 1));
    if (mode === 'net') {
        return value >= 0
            ? `rgba(16,185,129,${0.15 + intensity * 0.75})`
            : `rgba(244,63,94,${0.15 + intensity * 0.75})`;
    }
    const base = mode === 'income' ? [16, 185, 129] : [244, 63, 94];
    return `rgba(${base[0]},${base[1]},${base[2]},${0.15 + intensity * 0.75})`;
}

function formatCompactValue(val) {
    const abs = Math.abs(val);
    if (abs >= 1000) return `${(abs / 1000).toFixed(1)}k`;
    return `${Math.round(abs)}`;
}

export default function AnalysisHeatmap({
    calendar = {},
    formatCurrency,
    onDayClick,
    isLoading = false,
    type = 'all',
}) {
    const hasMonth = Boolean(calendar?.month && calendar?.days?.length);
    if (!hasMonth) return null;

    const days = calendar.days;
    const mode = resolveMode(type);

    const max = useMemo(() => {
        const values = days.filter(Boolean).map((d) => Math.abs(getValue(d, mode)));
        return Math.max(1, ...values);
    }, [days, mode]);

    const peak = useMemo(() => {
        let best = null;
        days.forEach((d) => {
            if (!d) return;
            const v = Math.abs(getValue(d, mode));
            if (!best || v > Math.abs(getValue(best, mode))) best = d;
        });
        return best;
    }, [days, mode]);

    const handleCellClick = (dayObj) => {
        if (dayObj && onDayClick) onDayClick(dayObj);
    };

    const modeLabel = mode === 'net' ? 'Net flow' : mode === 'income' ? 'Income' : 'Expense';
    const peakLabel = mode === 'net' ? 'Peak net' : mode === 'income' ? 'Peak income' : 'Peak spend';

    return (
        <Card className="border-zinc-800 h-full w-full flex flex-col">
            {/* Header — no tabs now; mode is driven by the global filter sheet */}
            <CardHeader className="pb-3 px-3 sm:px-6">
                <div className="flex flex-row items-center justify-between gap-2">
                    <div className="min-w-0">
                        <CardTitle className="text-sm sm:text-base font-semibold text-zinc-200 truncate">
                            {calendar.monthName || 'Activity Heatmap'}
                        </CardTitle>
                        <p className="text-xs text-zinc-400 truncate mt-0.5">
                            {peak
                                ? `${peakLabel}: ${formatCurrency(Math.abs(getValue(peak, mode)))} on ${peak.date}`
                                : 'No activity this month.'}
                        </p>
                    </div>

                    {/* Read-only indicator showing which mode is active */}
                    <span className="shrink-0 text-[10px] font-medium uppercase tracking-wider text-zinc-400 bg-zinc-900/60 border border-zinc-800/80 px-2 py-1 rounded-md">
                        {modeLabel}
                    </span>
                </div>
            </CardHeader>

            <CardContent className="px-2 sm:px-6 pt-0 relative flex-1 flex flex-col h-full">
                {isLoading && (
                    <div className="absolute inset-0 bg-background/60 backdrop-blur-xs z-10 flex items-center justify-center rounded-b-xl">
                        <div className="h-4 w-4 animate-spin rounded-full border-2 border-primary border-t-transparent" />
                    </div>
                )}

                {/* Weekday labels */}
                <div className="grid grid-cols-7 gap-0.5 sm:gap-1 text-center mb-0.5">
                    {['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'].map((d) => (
                        <div key={d} className="text-[9px] sm:text-[10px] font-medium text-zinc-500 py-0.5">
                            {d}
                        </div>
                    ))}
                </div>

                {/* Day grid — stretched to fill available height */}
                <div className="grid grid-cols-7 gap-0.5 sm:gap-1 text-center flex-1">
                    {days.map((dayObj, idx) => {
                        if (!dayObj) {
                            return <div key={`pad-${idx}`} className="min-h-[32px]" />;
                        }

                        const value = getValue(dayObj, mode);
                        const bg = getColor(value, max, mode);

                        return (
                            <div key={dayObj.date} className="flex items-center justify-center w-full">
                                <button
                                    type="button"
                                    onClick={() => handleCellClick(dayObj)}
                                    title={`${dayObj.date} | Income: ${formatCurrency(dayObj.income)} | Expense: ${formatCurrency(dayObj.expense)} | Net: ${formatCurrency((dayObj.income || 0) - (dayObj.expense || 0))}`}
                                    className={`w-full h-full min-h-[32px] rounded-md flex flex-col items-center justify-between px-0.5 py-0.5 transition-all border cursor-pointer hover:ring-1 hover:ring-zinc-500 ${
                                        dayObj.isToday
                                            ? 'border-primary ring-1 ring-primary/40'
                                            : 'border-zinc-800/60'
                                    }`}
                                    style={{ backgroundColor: bg }}
                                >
                                    <span className="text-[8px] sm:text-[9px] font-semibold text-zinc-200/90 self-start leading-none">
                                        {dayObj.dayNumber}
                                    </span>
                                    <span className="text-[7px] sm:text-[8px] font-semibold leading-none text-zinc-100/90 truncate w-full text-right">
                                        {value !== 0
                                            ? (value > 0 ? '+' : '-') + formatCompactValue(value)
                                            : ''}
                                    </span>
                                </button>
                            </div>
                        );
                    })}
                </div>

                {/* Compact legend — reflects current mode */}
                <div className="flex items-center justify-between mt-2 text-[10px] text-zinc-500 shrink-0">
                    <div className="flex items-center gap-1">
                        <span>Less</span>
                        {[0.15, 0.35, 0.55, 0.75, 0.95].map((a) => (
                            <span
                                key={a}
                                className="h-2.5 w-2.5 rounded-sm border border-zinc-800/40"
                                style={{
                                    backgroundColor:
                                        mode === 'expense'
                                            ? `rgba(244,63,94,${a})`
                                            : `rgba(16,185,129,${a})`,
                                }}
                            />
                        ))}
                        <span>More</span>
                    </div>
                    {mode === 'net' && (
                        <span className="flex items-center gap-1">
                            <span className="h-2.5 w-2.5 rounded-sm" style={{ backgroundColor: 'rgba(244,63,94,0.8)' }} />
                            Negative
                        </span>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}