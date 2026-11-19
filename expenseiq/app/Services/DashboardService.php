<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\ExpenseItem;
use App\Models\Wallet;
use App\Support\BubbleLayout;
use Carbon\Carbon;

class DashboardService
{
    /** How many categories get their own bubble; the rest are listed under "Other categories". */
    private const BUBBLES = 4;

    public function getDashboardData(int $userId): array
    {
        $now = now();

        // ---- this month, from the items (the single source of truth for money figures)
        $monthSpent = round((float) $this->itemsInMonth($userId, $now)->sum('expense_items.amount'), 2);

        $lastMonthSpent = round(
            (float) $this->itemsInMonth($userId, $now->copy()->subMonthNoOverflow())->sum('expense_items.amount'),
            2
        );

        $byCategory = $this->itemsInMonth($userId, $now)
            ->join('categories', 'categories.id', '=', 'expense_items.category_id')
            ->selectRaw('categories.id, categories.category_name AS name, SUM(expense_items.amount) AS total')
            ->groupBy('categories.id', 'categories.category_name')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => [
                'name'    => $row->name,
                'value'   => (float) $row->total,
                'percent' => $monthSpent > 0 ? round($row->total / $monthSpent * 100, 1) : 0,
            ]);

        // ---- today
        $todayExpenses = Expense::with(['items.category', 'wallet'])
            ->where('user_id', $userId)
            ->whereDate('expense_date', $now->toDateString())
            ->latest()
            ->latest('id')
            ->get();

        // ---- wallets
        $wallets = Wallet::where('user_id', $userId)->orderBy('id')->get();

        return [
            'monthLabel' => $now->format('F Y'),

            // Summary cards
            'todayCount'  => $todayExpenses->count(),
            'todayTotal'  => round((float) $todayExpenses->sum('amount'), 2),
            'moneyOnHand' => round((float) $wallets->sum('balance'), 2),
            'walletCount' => $wallets->count(),
            'monthSpent'  => $monthSpent,
            // null when last month had no spending (nothing to compare with)
            'monthChange' => $lastMonthSpent > 0
                ? round(($monthSpent - $lastMonthSpent) / $lastMonthSpent * 100, 1)
                : null,

            // Expense breakdown
            'bubbles'         => BubbleLayout::pack($byCategory->take(self::BUBBLES)->all()),
            'otherCategories' => $byCategory->slice(self::BUBBLES)->values()->all(),

            // Lists
            'todayExpenses' => $todayExpenses,
            'wallets'       => $wallets,
        ];
    }

    /** Items of one user's purchases in the month of $date. A fresh query each call (builders are mutable). */
    private function itemsInMonth(int $userId, Carbon $date)
    {
        return ExpenseItem::query()
            ->join('expenses', 'expenses.id', '=', 'expense_items.expense_id')
            ->where('expenses.user_id', $userId)
            ->whereYear('expenses.expense_date', $date->year)
            ->whereMonth('expenses.expense_date', $date->month);
    }
}