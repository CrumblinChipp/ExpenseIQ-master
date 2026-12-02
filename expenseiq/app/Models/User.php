<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use App\Models\Expense;
use App\Models\Wallet;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

        protected $fillable = [
            'first_name',
            'last_name',
            'nickname',
            'age',
            'occupation',
            'income_sources',
            'email',
            'password',
            'is_onboarded',
        ];

        protected $casts = [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'income_sources' => 'array',
            'tours_seen' => 'array',
        ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function wallets()
    {
        return $this->hasMany(Wallet::class);
    }
}