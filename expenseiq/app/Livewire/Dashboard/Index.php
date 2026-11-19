<?php

namespace App\Livewire\Dashboard;

use App\Services\DashboardService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The dashboard page. It replaces DashboardController so the numbers update
 * by themselves after a quick expense is saved or a wallet is changed.
 */
class Index extends Component
{
    // Handling these events is enough: Livewire re-renders the page afterwards with fresh numbers.
    #[On('expense-saved')]
    #[On('wallets-updated')]
    public function refreshDashboard(): void
    {
        //
    }

    public function render()
    {
        return view('livewire.dashboard.index', [
            'dashboard' => app(DashboardService::class)->getDashboardData(Auth::id()),
        ])->layout('layouts.app');
    }
}