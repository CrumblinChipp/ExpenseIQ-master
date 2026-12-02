<?php

namespace App\Livewire\Dashboard;

use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The "Wallets" card on the dashboard: where the user keeps money and how much is in each.
 * The balance is whatever the user types here; expenses that pick the wallet then subtract from it.
 */
class Wallets extends Component
{
    private const MAX_WALLETS = 10;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name = '';
    public string $type = 'cash';
    public string $balance = '';

    // A quick expense (or any expense) changed a balance: handling the event re-renders the list.
    #[On('expense-saved')]
    #[On('wallets-updated')]
    public function refreshList(): void
    {
        //
    }

    public function openCreate(): void
    {
        $this->resetValidation();
        $this->reset(['editingId', 'name', 'balance']);
        $this->type = 'cash';

        $this->showForm = true;
    }

    public function openEdit(int $id): void
    {
        $wallet = Wallet::where('user_id', Auth::id())->findOrFail($id);

        $this->resetValidation();

        $this->editingId = $wallet->id;
        $this->name      = $wallet->name;
        $this->type      = $wallet->type;
        $this->balance   = (string) $wallet->balance;

        $this->showForm = true;
    }

    public function closeForm(): void
    {
        $this->showForm = false;
        $this->editingId = null;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->name = Str::squish($this->name);

        $this->validate([
            'name' => [
                'required',
                'string',
                'max:40',
                Rule::unique('wallets', 'name')->where('user_id', Auth::id())->ignore($this->editingId),
            ],
            'type'    => ['required', Rule::in(array_keys(Wallet::TYPES))],
            'balance' => ['required', 'numeric', 'between:-9999999,9999999'],
        ], [
            'name.unique'      => 'You already have a wallet with that name.',
            'balance.required' => 'Enter how much is in this wallet (0 is fine).',
            'balance.numeric'  => 'Enter how much is in this wallet (0 is fine).',
        ]);

        if ($this->editingId) {

            Wallet::where('user_id', Auth::id())
                ->findOrFail($this->editingId)
                ->update([
                    'name'    => $this->name,
                    'type'    => $this->type,
                    'balance' => $this->balance,
                ]);

        } else {

            if (Wallet::where('user_id', Auth::id())->count() >= self::MAX_WALLETS) {
                $this->addError('name', 'You can have up to ' . self::MAX_WALLETS . ' wallets.');

                return;
            }

            Wallet::create([
                'user_id' => Auth::id(),
                'name'    => $this->name,
                'type'    => $this->type,
                'balance' => $this->balance,
            ]);
        }

        $this->closeForm();

        // The dashboard totals and the quick expense buttons listen for this.
        $this->dispatch('wallets-updated');
    }

    public function delete(): void
    {
        if (! $this->editingId) {
            return;
        }

        // Past expenses stay; they just no longer point to a wallet.
        Wallet::where('user_id', Auth::id())->whereKey($this->editingId)->delete();

        $this->closeForm();

        $this->dispatch('wallets-updated');
    }

    /**
     * Called from the "Add money" keypad (resources/js/add-money.js).
     * Returns ['ok' => true] or ['ok' => false, 'message' => '...'].
     *
     * @param string          $amount   e.g. "250.5"
     * @param int|string|null $walletId
     * @param string|null     $source   where the money came from, e.g. "Salary" (optional)
     */
    public function addMoney(string $amount, $walletId, ?string $source = null): array
    {
        $userId = Auth::id();
        $source = filled($source) ? Str::limit(Str::squish($source), 60, '') : null;

        $validator = Validator::make(
            ['amount' => $amount, 'wallet_id' => $walletId],
            [
                'amount'    => ['required', 'numeric', 'min:0.01', 'max:9999999.99', 'decimal:0,2'],
                'wallet_id' => ['required', Rule::exists('wallets', 'id')->where('user_id', $userId)],
            ],
            [
                'amount.required'  => 'Enter an amount first.',
                'amount.numeric'   => 'Enter an amount first.',
                'amount.min'       => 'Enter an amount first.',
                'amount.max'       => 'That amount is too large.',
                'amount.decimal'   => 'Use at most 2 decimal places.',
                'wallet_id.exists' => 'That wallet no longer exists.',
            ]
        );

        if ($validator->fails()) {
            return ['ok' => false, 'message' => $validator->errors()->first()];
        }

        app(WalletService::class)->deposit($userId, $walletId, $amount, $source);

        // The dashboard totals, the list and the quick expense buttons listen for this.
        $this->dispatch('wallets-updated');

        return ['ok' => true];
    }

    public function render()
    {
        return view('livewire.dashboard.wallets', [
            'wallets' => Wallet::where('user_id', Auth::id())->orderBy('id')->get(),
            'types'   => Wallet::TYPES,
        ]);
    }
}