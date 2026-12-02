<?php

namespace App\Services\AI;

use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseItem;
use App\Models\Wallet;
use App\Models\WalletDeposit;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Builds the small, pre-computed summary of ONE user's money that the chat
 * assistant is allowed to see. The numbers are calculated here (SQL/PHP), not by the model,
 * so averages, totals and patterns are always correct and the prompt stays small.
 *
 * Data model:
 *   expenses         = one purchase / receipt (date, title)
 *   expense_items    = the lines of that purchase, each with its own category and amount
 *   wallets          = where the user keeps money (balance)
 *   wallet_deposits  = money the user added to a wallet ("Add money"): this app's income
 * All spending figures are summed from expense_items (the single source of truth).
 *
 * Sections of the result:
 *   this_month, monthly_totals_last_6  -> what was spent now and over the last 6 months
 *   money                              -> wallets, money on hand, income, income minus spending
 *   patterns                           -> pace, weekdays, category trends, frequent items...
 *
 * Works on SQLite (tests) and MySQL (app): no DB-specific functions.
 */
class ExpenseContextBuilder
{
    private const WEEKDAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public function build(int $userId): array
    {
        $now = now();

        // Items belonging to this user, in the current month. Fresh query each call (builders are mutable).
        $monthItems = fn () => ExpenseItem::query()
            ->join('expenses', 'expenses.id', '=', 'expense_items.expense_id')
            ->where('expenses.user_id', $userId)
            ->whereYear('expenses.expense_date', $now->year)
            ->whereMonth('expenses.expense_date', $now->month);

        // Spent, item count and purchase count per category.
        $perCategory = $monthItems()
            ->join('categories', 'categories.id', '=', 'expense_items.category_id')
            ->selectRaw(
                'categories.category_name AS category, '
                . 'SUM(expense_items.amount) AS total, '
                . 'COUNT(*) AS items, '
                . 'COUNT(DISTINCT expense_items.expense_id) AS transactions'
            )
            ->groupBy('categories.category_name')
            ->get()
            ->keyBy('category');

        // Every category is listed (even with 0 spent) so the model sees the full picture.
        $categories = Category::visibleTo($userId)->orderBy('category_name')->get()
            ->map(function ($category) use ($perCategory) {
                $row = $perCategory->get($category->category_name);

                return [
                    'category'     => $category->category_name,
                    'spent'        => round((float) ($row->total ?? 0), 2),
                    'items'        => (int) ($row->items ?? 0),
                    'transactions' => (int) ($row->transactions ?? 0),
                ];
            })
            ->sortByDesc('spent')
            ->values();

        $totalSpent   = round((float) $monthItems()->sum('expense_items.amount'), 2);
        $itemCount    = (int) $monthItems()->count();
        $transactions = (int) $monthItems()->distinct()->count('expense_items.expense_id');
        $highest      = $categories->first();

        return [
            'currency' => 'PHP (₱)',
            'today'    => $now->toDateString(),

            'this_month' => [
                'month'               => $now->format('F Y'),
                'total_spent'         => $totalSpent,
                'transactions'        => $transactions,   // purchases / receipts
                'items'               => $itemCount,      // individual lines inside them
                'average_expense'     => $transactions ? round($totalSpent / $transactions, 2) : 0, // per transaction
                'average_item_amount' => $itemCount ? round($totalSpent / $itemCount, 2) : 0,       // per item
                'highest_category'    => ($highest && $highest['spent'] > 0) ? $highest['category'] : null,
                'by_category'         => $categories->all(),
                'largest_purchases'   => $this->largestPurchases($monthItems),
                'largest_items'       => $this->largestItems($monthItems),
            ],

            // Oldest -> newest, current month last, missing months filled with 0.
            'monthly_totals_last_6' => $this->lastSixMonths($userId),

            // Wallets, income (money added to wallets) and what is left after spending.
            'money' => $this->money($userId, $now, $totalSpent),

            // How the user spends: pace, weekdays, trends, frequent items.
            'patterns' => $this->patterns($userId, $now),
        ];
    }

    // ------------------------------------------------------------------ spending lists

    /** Top 5 whole purchases (all items of an expense added together). */
    private function largestPurchases(callable $monthItems): array
    {
        $totals = $monthItems()
            ->selectRaw('expense_items.expense_id AS expense_id, SUM(expense_items.amount) AS total')
            ->groupBy('expense_items.expense_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $expenses = Expense::whereIn('id', $totals->pluck('expense_id'))->get()->keyBy('id');

        return $totals->map(function ($row) use ($expenses) {
            $expense = $expenses->get($row->expense_id);

            return [
                'description' => Str::limit($expense?->description ?? 'Expense', 60),
                'amount'      => round((float) $row->total, 2),
                'date'        => $expense?->expense_date?->toDateString(),
            ];
        })->all();
    }

    /** Top 5 single items. */
    private function largestItems(callable $monthItems): array
    {
        return $monthItems()
            ->select('expense_items.*')
            ->with(['category', 'expense'])
            ->orderByDesc('expense_items.amount')
            ->limit(5)
            ->get()
            ->map(fn ($item) => [
                'description' => Str::limit($item->description, 60),
                'amount'      => round((float) $item->amount, 2),
                'category'    => $item->category?->category_name,
                'purchase'    => Str::limit($item->expense?->description ?? '', 60),
                'date'        => $item->expense?->expense_date?->toDateString(),
            ])
            ->all();
    }

    /** @return string[] e.g. ['2026-07', ..., '2026-12'] (oldest first, current month last) */
    private function sixMonthKeys(): array
    {
        $start = now()->startOfMonth()->subMonths(5);

        return array_map(fn ($i) => $start->copy()->addMonths($i)->format('Y-m'), range(0, 5));
    }

    /** @return array<string, float> e.g. ['2026-07' => 0, ..., '2026-12' => 3450.5] */
    private function lastSixMonths(int $userId): array
    {
        $start  = now()->startOfMonth()->subMonths(5);
        $totals = [];

        for ($i = 0; $i < 6; $i++) {
            $totals[$start->copy()->addMonths($i)->format('Y-m')] = 0.0;
        }

        ExpenseItem::query()
            ->join('expenses', 'expenses.id', '=', 'expense_items.expense_id')
            ->where('expenses.user_id', $userId)
            ->where('expenses.expense_date', '>=', $start->toDateString())
            ->get(['expenses.expense_date', 'expense_items.amount'])
            ->each(function ($row) use (&$totals) {
                $key = Carbon::parse($row->expense_date)->format('Y-m');

                if (array_key_exists($key, $totals)) {
                    $totals[$key] += (float) $row->amount;
                }
            });

        return array_map(fn ($v) => round($v, 2), $totals);
    }

    // ------------------------------------------------------------------ money / income

    /**
     * Income in this app = money the user added to a wallet with "Add money" (wallet_deposits).
     * Editing a wallet balance by hand is a correction, not income, so it never shows up here.
     */
    private function money(int $userId, Carbon $now, float $monthSpent): array
    {
        $months  = $this->sixMonthKeys();
        $thisKey = $now->format('Y-m');

        $wallets = Wallet::where('user_id', $userId)->orderBy('id')->get();

        $deposits = WalletDeposit::where('user_id', $userId)
            ->where('deposited_on', '>=', $now->copy()->startOfMonth()->subMonths(5)->toDateString())
            ->get(['amount', 'source', 'deposited_on']);

        $byMonth = array_fill_keys($months, 0.0);

        foreach ($deposits as $deposit) {
            $key = $deposit->deposited_on->format('Y-m');

            if (array_key_exists($key, $byMonth)) {
                $byMonth[$key] += (float) $deposit->amount;
            }
        }

        $income = round($byMonth[$thisKey], 2);

        $bySource = $deposits
            ->filter(fn ($d) => $d->deposited_on->format('Y-m') === $thisKey)
            ->groupBy(fn ($d) => filled($d->source) ? $d->source : 'Unspecified')
            ->map(fn ($group, $source) => [
                'source' => $source,
                'amount' => round($group->sum(fn ($d) => (float) $d->amount), 2),
            ])
            ->sortByDesc('amount')
            ->values()
            ->all();

        return [
            'money_on_hand'  => round((float) $wallets->sum('balance'), 2), // all wallet balances added together
            'wallets'        => $wallets->map(fn ($w) => [
                'name'    => $w->name,
                'type'    => $w->typeLabel(),
                'balance' => round((float) $w->balance, 2),
            ])->all(),

            // false = the user has never used "Add money", so there is no income data at all.
            'income_recorded'               => WalletDeposit::where('user_id', $userId)->exists(),
            'income_this_month'             => $income,
            'income_by_source_this_month'   => $bySource,
            'income_last_6_months'          => array_map(fn ($v) => round($v, 2), $byMonth),
            'income_minus_spending_this_month' => round($income - $monthSpent, 2),
            'saved_percent_of_income_this_month' => $income > 0
                ? round(($income - $monthSpent) / $income * 100, 1)
                : null,
        ];
    }

    // ------------------------------------------------------------------ patterns

    private function patterns(int $userId, Carbon $now): array
    {
        $months = $this->sixMonthKeys();
        $start  = $now->copy()->startOfMonth()->subMonths(5);

        // One query: every item of the last 6 months. Everything below is worked out from it.
        $rows = ExpenseItem::query()
            ->join('expenses', 'expenses.id', '=', 'expense_items.expense_id')
            ->join('categories', 'categories.id', '=', 'expense_items.category_id')
            ->where('expenses.user_id', $userId)
            ->where('expenses.expense_date', '>=', $start->toDateString())
            ->toBase()
            ->get([
                'expenses.id AS expense_id',
                'expenses.expense_date AS date',
                'expense_items.description AS item',
                'expense_items.amount AS amount',
                'categories.category_name AS category',
            ])
            ->map(fn ($r) => [
                'expense_id' => $r->expense_id,
                'date'       => Carbon::parse($r->date)->startOfDay(),
                'item'       => trim((string) $r->item),
                'amount'     => (float) $r->amount,
                'category'   => $r->category,
            ]);

        $perDayAll = $rows
            ->groupBy(fn ($r) => $r['date']->toDateString())
            ->map(fn ($group) => round($group->sum('amount'), 2));

        return [
            'this_month_pace'               => $this->pace($perDayAll, $now),
            'last_14_days'                  => $this->lastDays($perDayAll, $now, 14),
            'weekday_spending_last_90_days' => $this->weekdays($rows, $now),
            'part_of_month_last_6_months'   => $this->partsOfMonth($rows),
            'category_trend_last_6_months'  => [
                'months'     => $months,
                'categories' => $this->categoryTrend($rows, $months),
            ],
            'category_change_vs_last_month' => $this->categoryChange($rows, $months),
            'frequent_items_last_6_months'  => $this->frequentItems($rows),
        ];
    }

    /** How fast this month's money is going, and where that leads if the pace continues. */
    private function pace($perDayAll, Carbon $now): array
    {
        $monthKey = $now->format('Y-m');
        $perDay   = $perDayAll->filter(fn ($amount, $date) => str_starts_with($date, $monthKey));

        $total       = round($perDay->sum(), 2);
        $average     = round($total / max(1, $now->day), 2);
        $busiestDate = $perDay->sortDesc()->keys()->first();

        return [
            'days_passed'           => $now->day,
            'days_in_month'         => $now->daysInMonth,
            'days_with_spending'    => $perDay->count(),
            'average_per_day'       => $average,
            'projected_month_total' => round($average * $now->daysInMonth, 2), // an estimate, if the pace continues
            'busiest_day'           => $busiestDate ? ['date' => $busiestDate, 'amount' => $perDay[$busiestDate]] : null,
        ];
    }

    /** @return array<string, float> the last $count days, oldest first, days with no spending = 0 */
    private function lastDays($perDayAll, Carbon $now, int $count): array
    {
        $days = [];

        for ($i = $count - 1; $i >= 0; $i--) {
            $date        = $now->copy()->subDays($i)->toDateString();
            $days[$date] = (float) ($perDayAll[$date] ?? 0);
        }

        return $days;
    }

    /** Total and per-day average for each day of the week over the last 90 days. */
    private function weekdays($rows, Carbon $now): array
    {
        $since       = $now->copy()->subDays(89)->startOfDay();
        $occurrences = array_fill_keys(self::WEEKDAYS, 0);

        for ($d = $since->copy(); $d->lte($now); $d->addDay()) {
            $occurrences[$d->format('l')]++;
        }

        $byDay = $rows
            ->filter(fn ($r) => $r['date']->gte($since))
            ->groupBy(fn ($r) => $r['date']->format('l'));

        $days = collect(self::WEEKDAYS)->map(function ($day) use ($byDay, $occurrences) {
            $group = $byDay->get($day, collect());
            $total = round($group->sum('amount'), 2);

            return [
                'day'             => $day,
                'total'           => $total,
                'transactions'    => $group->pluck('expense_id')->unique()->count(),
                'average_per_day' => $occurrences[$day] ? round($total / $occurrences[$day], 2) : 0,
            ];
        });

        $all     = $days->sum('total');
        $highest = $days->sortByDesc('total')->first();
        $weekend = $days->whereIn('day', ['Saturday', 'Sunday'])->sum('total');

        return [
            'by_day'          => $days->all(),
            'highest_day'     => ($highest && $highest['total'] > 0) ? $highest['day'] : null,
            'weekend_percent' => $all > 0 ? round($weekend / $all * 100, 1) : null,
        ];
    }

    /** Is the money spent early, mid or late in the month? (last 6 months together) */
    private function partsOfMonth($rows): array
    {
        $parts = ['Days 1-10' => 0.0, 'Days 11-20' => 0.0, 'Days 21-end' => 0.0];

        foreach ($rows as $row) {
            $day   = $row['date']->day;
            $label = $day <= 10 ? 'Days 1-10' : ($day <= 20 ? 'Days 11-20' : 'Days 21-end');

            $parts[$label] += $row['amount'];
        }

        $all = array_sum($parts);

        return collect($parts)->map(fn ($total, $label) => [
            'period'  => $label,
            'total'   => round($total, 2),
            'percent' => $all > 0 ? round($total / $all * 100, 1) : 0,
        ])->values()->all();
    }

    /** Monthly amounts per category (same order as $months), biggest category first. */
    private function categoryTrend($rows, array $months): array
    {
        return $rows
            ->groupBy('category')
            ->map(function ($group, $category) use ($months) {
                $byMonth = $group
                    ->groupBy(fn ($r) => $r['date']->format('Y-m'))
                    ->map(fn ($g) => round($g->sum('amount'), 2));

                $series = array_map(fn ($month) => (float) $byMonth->get($month, 0), $months);

                return [
                    'category'       => $category,
                    'total_6_months' => round(array_sum($series), 2),
                    'monthly'        => $series,
                ];
            })
            ->sortByDesc('total_6_months')
            ->values()
            ->all();
    }

    /** This month vs last month, per category, biggest change first. */
    private function categoryChange($rows, array $months): array
    {
        return collect($this->categoryTrend($rows, $months))
            ->map(function ($category) {
                $previous = $category['monthly'][4];
                $current  = $category['monthly'][5];

                return [
                    'category'       => $category['category'],
                    'this_month'     => $current,
                    'last_month'     => $previous,
                    'change_percent' => $previous > 0 ? round(($current - $previous) / $previous * 100, 1) : null,
                ];
            })
            ->filter(fn ($c) => $c['this_month'] > 0 || $c['last_month'] > 0)
            ->sortByDesc(fn ($c) => abs($c['this_month'] - $c['last_month']))
            ->values()
            ->all();
    }

    /** The items bought most often in the last 6 months (at least twice). */
    private function frequentItems($rows): array
    {
        return $rows
            ->groupBy(fn ($r) => Str::of($r['item'])->lower()->squish()->toString())
            ->filter(fn ($group, $key) => $key !== '' && $group->count() >= 2)
            ->map(fn ($group) => [
                'item'     => Str::limit($group->first()['item'], 40),
                'category' => $group->first()['category'],
                'times'    => $group->count(),
                'total'    => round($group->sum('amount'), 2),
                'average'  => round($group->avg('amount'), 2),
            ])
            ->sortByDesc('times')
            ->take(8)
            ->values()
            ->all();
    }
}