<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money added to a wallet. Created by WalletService::deposit(), never by hand,
 * so a deposit and the wallet's new balance always change together.
 */
class WalletDeposit extends Model
{
    protected $fillable = [
        'user_id',
        'wallet_id',
        'amount',
        'source',
        'deposited_on',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'deposited_on' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}