<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    /** Wallet kinds the user can pick from: key => label + Font Awesome icon. */
    public const TYPES = [
        'cash'    => ['label' => 'Cash',     'icon' => 'fa-money-bill-wave'],
        'bank'    => ['label' => 'Bank',     'icon' => 'fa-building-columns'],
        'ewallet' => ['label' => 'E-wallet', 'icon' => 'fa-mobile-screen-button'],
        'card'    => ['label' => 'Card',     'icon' => 'fa-credit-card'],
    ];

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'balance',
    ];

    protected $casts = [
        'balance' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(WalletDeposit::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type]['label'] ?? 'Wallet';
    }

    public function iconClass(): string
    {
        return self::TYPES[$this->type]['icon'] ?? 'fa-wallet';
    }
}