<?php

namespace App\Services;

use App\Models\Wallet;

/**
 * The only place that changes a wallet's balance because of an expense.
 * Callers are responsible for checking that the wallet belongs to the user
 * (the Livewire components do this with an `exists` rule).
 *
 * Passing null (an expense with no wallet) does nothing, so old expenses
 * and wallet-less expenses keep working.
 */
class WalletService
{
    /** An expense was saved: take its amount out of the wallet. */
    public function charge(int|string|null $walletId, float $amount): void
    {
        $this->move($walletId, -$amount);
    }

    /** An expense was deleted or changed: put its old amount back. */
    public function refund(int|string|null $walletId, float $amount): void
    {
        $this->move($walletId, $amount);
    }

    private function move(int|string|null $walletId, float $delta): void
    {
        if (blank($walletId) || $delta == 0.0) {
            return;
        }

        // increment/decrement run as one atomic UPDATE, so two quick saves can't overwrite each other.
        $query = Wallet::whereKey($walletId);

        $delta > 0
            ? $query->increment('balance', $delta)
            : $query->decrement('balance', abs($delta));
    }
}