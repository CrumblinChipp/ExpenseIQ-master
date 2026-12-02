<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseItem;
use Carbon\Carbon;

class ReportService
{
    /**
     * Chart colours. A category gets its colour from its position in the user's category list,
     * so "Grocery" keeps the same colour in every chart and every year.
     */
    private const PALETTE = [
        '#F5C000', '#E8588C', '#7A5A00', '#F7B6D2', '#98004B', '#FF9B85',
        '#8A9A2B', '#4D3900', '#2A9D8F', '#B497D6', '#F08A24', '#B3123A',
    ];

    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    /** Items of one user, joined to their purchase, optionally limited to one category. */
    private function itemsQuery(int $userId, $category = 'all', ?array $categoryIds = null)
    {
        return ExpenseItem::query()
            ->join('expenses', 'expenses.id', '=', 'expense_items.expense_id')
            ->where('expenses.user_id', $userId)
            ->when(
                filled($category) && $category !== 'all',
                fn ($q) => $q->where('expense_items.category_id', $category)
            )
            // null = no filter. An empty array matches nothing, which is right for "nothing ticked".
            ->when(
                $categoryIds !== null,
                fn ($q) => $q->whereIn('expense_items.category_id', $categoryIds)
            );
    }

    // ------------------------------------------------------------------
    //  RECORDS PAGE (calendar, trends, category breakdown)
    // ------------------------------------------------------------------

    /** Years the year picker offers: newest first, from the user's first expense to now. */
    public function availableYears(int $userId): array
    {
        $first = Expense::where('user_id', $userId)->min('expense_date');
        $last  = Expense::where('user_id', $userId)->max('expense_date');

        $from = $first ? Carbon::parse($first)->year : now()->year;
        $to   = max(now()->year, $last ? Carbon::parse($last)->year : now()->year);

        return range($to, min($from, $to));
    }

    public function getRecordsOverview(int $userId, int $year, ?array $categoryIds = null): array
    {
        $today = now()->startOfDay();

        return [
            'calendar'  => $this->spendingCalendar($userId, $year, $today, $categoryIds),
            'trends'    => $this->trends($userId, $today, $categoryIds),
            'breakdown' => $this->categoryBreakdown($userId, $year, $categoryIds),
        ];
    }

    /**
     * Total spent per day between two dates (inclusive), as ['2026-11-19' => 350.0, ...].
     * Days without spending are simply missing.
     */
    private function dailyTotals(int $userId, Carbon $from, Carbon $to, ?array $categoryIds = null): array
    {
        $totals = [];

        $this->itemsQuery($userId, 'all', $categoryIds)
            ->whereDate('expenses.expense_date', '>=', $from->toDateString())
            ->whereDate('expenses.expense_date', '<=', $to->toDateString())
            ->selectRaw('expenses.expense_date as day, SUM(expense_items.amount) as total')
            ->groupBy('expenses.expense_date')
            ->get()
            ->each(function ($row) use (&$totals) {
                $key          = Carbon::parse($row->day)->toDateString();
                $totals[$key] = ($totals[$key] ?? 0) + (float) $row->total;
            });

        return array_map(fn ($v) => round($v, 2), $totals);
    }

    // ---------------------------------------------------------------- calendar

    /**
     * One year as GitHub-style weeks (Sunday first). Each day gets a level from 0 to 4:
     * 0 = nothing spent, 1-4 = quartiles of the user's own spending days, so one huge
     * purchase does not wash out every other day.
     */
    private function spendingCalendar(int $userId, int $year, Carbon $today, ?array $categoryIds = null): array
    {
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end   = Carbon::create($year, 12, 31)->startOfDay();

        $perDay = $this->dailyTotals($userId, $start, $end, $categoryIds);

        $positive = collect($perDay)->filter(fn ($v) => $v > 0)->sort()->values();
        $count    = $positive->count();
        $cuts     = $count
            ? array_map(fn ($p) => $positive[(int) floor(($count - 1) * $p)], [0.25, 0.5, 0.75])
            : [0, 0, 0];

        $weeks = [];
        $days  = array_fill(0, $start->dayOfWeek, null); // blank cells before Jan 1
        $month = '';

        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $amount = $perDay[$d->toDateString()] ?? 0.0;

            if ($d->day === 1) {
                $month = $d->format('M'); // month label goes above the week that contains the 1st
            }

            $days[] = [
                'label'  => $d->format('D, M j, Y'),
                'amount' => $amount,
                'level'  => $this->levelFor($amount, $cuts),
                'future' => $d->gt($today),
            ];

            if (count($days) === 7) {
                $weeks[] = ['month' => $month, 'days' => $days];
                $days    = [];
                $month   = '';
            }
        }

        if ($days !== []) {
            $weeks[] = ['month' => $month, 'days' => array_pad($days, 7, null)];
        }

        $busiest = null;

        if ($perDay !== []) {
            $date    = array_search(max($perDay), $perDay);
            $busiest = [
                'label'  => Carbon::parse($date)->format('M j'),
                'amount' => $perDay[$date],
            ];
        }

        return [
            'weeks'       => $weeks,
            'total'       => round(array_sum($perDay), 2),
            'active_days' => $count,
            'busiest'     => $busiest,
        ];
    }

    private function levelFor(float $amount, array $cuts): int
    {
        if ($amount <= 0) {
            return 0;
        }

        foreach ($cuts as $i => $cut) {
            if ($amount <= $cut) {
                return $i + 1;
            }
        }

        return 4;
    }

    // ---------------------------------------------------------------- trends

    /**
     * Daily = the last 30 days. Weekly = the last 12 rolling weeks of 7 days,
     * the newest week ending today.
     */
    private function trends(int $userId, Carbon $today, ?array $categoryIds = null): array
    {
        $from   = $today->copy()->subDays(83);
        $perDay = $this->dailyTotals($userId, $from, $today, $categoryIds); 

        // Daily
        $labels = $titles = $data = [];

        for ($i = 29; $i >= 0; $i--) {
            $day      = $today->copy()->subDays($i);
            $labels[] = $day->format('M j');
            $titles[] = $day->format('D, M j, Y');
            $data[]   = $perDay[$day->toDateString()] ?? 0.0;
        }

        $daily = $this->series($labels, $titles, $data);

        // Weekly
        $labels = $titles = $data = [];

        for ($w = 0; $w < 12; $w++) {
            $weekStart = $from->copy()->addDays($w * 7);
            $sum       = 0.0;

            for ($i = 0; $i < 7; $i++) {
                $sum += $perDay[$weekStart->copy()->addDays($i)->toDateString()] ?? 0.0;
            }

            $labels[] = $weekStart->format('M j');
            $titles[] = $weekStart->format('M j') . ' – ' . $weekStart->copy()->addDays(6)->format('M j, Y');
            $data[]   = round($sum, 2);
        }

        $weekly = $this->series($labels, $titles, $data);

        return ['daily' => $daily, 'weekly' => $weekly];
    }

    /** Chart data plus the quick numbers shown above it. Lowest ignores periods with no spending. */
    private function series(array $labels, array $titles, array $data): array
    {
        $total = round(array_sum($data), 2);
        $spent = array_filter($data, fn ($v) => $v > 0);

        $highest = $spent ? max($spent) : 0.0;
        $lowest  = $spent ? min($spent) : 0.0;

        return [
            'labels'  => $labels,
            'titles'  => $titles,
            'data'    => $data,
            'total'   => $total,
            'average' => count($data) ? round($total / count($data), 2) : 0.0,
            'highest' => [
                'amount' => $highest,
                'label'  => $spent ? $titles[array_search($highest, $data)] : '—',
            ],
            'lowest' => [
                'amount' => $lowest,
                'label'  => $spent ? $titles[array_search($lowest, $data)] : '—',
            ],
        ];
    }

    // ---------------------------------------------------------------- categories x months

    /**
     * For the chosen year: every category that has spending, with its year total and its 12 monthly amounts.
     * Sorted biggest first, which is also the order the stacks are drawn in.
     */
    private function categoryBreakdown(int $userId, int $year, ?array $categoryIds = null): array
    {
        $rows = $this->itemsQuery($userId, 'all', $categoryIds) 
            ->whereYear('expenses.expense_date', $year)
            ->get([
                'expenses.expense_date as expense_date',
                'expense_items.category_id as category_id',
                'expense_items.amount as amount',
            ]);

        $byCategory = [];

        foreach ($rows as $row) {
            $month = Carbon::parse($row->expense_date)->month;

            $byCategory[$row->category_id] ??= array_fill(1, 12, 0.0);
            $byCategory[$row->category_id][$month] += (float) $row->amount;
        }

        $all      = Category::visibleTo($userId)->orderBy('id')->get(['id', 'category_name']);
        $names    = $all->pluck('category_name', 'id')->all();
        $position = $all->pluck('id')->flip()->all();

        $categories = collect($byCategory)
            ->map(fn ($months, $id) => [
                'id'     => (int) $id,
                'name'   => $names[$id] ?? 'Uncategorized',
                'color'  => self::PALETTE[($position[$id] ?? 0) % count(self::PALETTE)],
                'total'  => round(array_sum($months), 2),
                'months' => array_map(fn ($v) => round($v, 2), array_values($months)),
            ])
            ->filter(fn ($c) => $c['total'] > 0)
            ->sortByDesc('total')
            ->values();

        return [
            'months'     => self::MONTHS,
            'total'      => round($categories->sum('total'), 2),
            'categories' => $categories->all(),
        ];
    }

    // ------------------------------------------------------------------
    //  EXPORT (CSV / PDF)
    // ------------------------------------------------------------------

    /**
     * Used by the CSV / PDF export.
     * 'expenses' is a list of ITEMS (one row per item), each with its category and purchase loaded.
     */
    public function getReportByDateRange(
        int $userId,
        string $from,
        string $to,
        $category = 'all'
    ): array {
        $items = $this->itemsQuery($userId, $category)
            ->whereBetween('expenses.expense_date', [$from, $to])
            ->with(['category', 'expense'])
            ->select('expense_items.*')
            ->orderBy('expenses.expense_date')
            ->orderBy('expense_items.id')
            ->get();

        $categorySummary = $items
            ->groupBy(fn ($item) => $item->category?->category_name ?? 'Uncategorized')
            ->map(fn ($group) => $group->sum('amount'))
            ->sortDesc();

        return [
            'expenses'        => $items,
            'transactions'    => $items->pluck('expense_id')->unique()->count(),
            'totalExpenses'   => $items->sum('amount'),
            'categorySummary' => $categorySummary,
        ];
    }
}