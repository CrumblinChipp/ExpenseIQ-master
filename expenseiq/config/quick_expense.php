<?php

namespace App\Livewire\Dashboard;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * "Quick expense": a keypad + category buttons that records an expense in a few taps.
 * It is saved like any other expense: one expense with ONE item, no notes.
 *
 * The keypad itself runs in the browser (resources/js/quick-expense.js);
 * only the final save() call comes here.
 */
class QuickExpense extends Component
{
    // Display-only lists for the buttons. Every value sent back is validated again in save().
    #[Locked]
    public array $categoryOptions = [];

    #[Locked]
    public array $walletOptions = [];

    #[Locked]
    public array $contexts = [];

    public function mount(): void
    {
        $this->contexts = config('quick_expense.contexts', []);

        $this->loadOptions();
    }

    // A wallet was added, renamed or deleted from the Wallets card.
    #[On('wallets-updated')]
    public function loadOptions(): void
    {
        $this->categoryOptions = Category::visibleTo(Auth::id())
            ->orderBy('category_name')
            ->get()
            ->map(fn ($category) => ['id' => $category->id, 'name' => $category->category_name])
            ->values()
            ->all();

        $this->walletOptions = Wallet::where('user_id', Auth::id())
            ->orderBy('id')
            ->get()
            ->map(fn ($wallet) => ['id' => $wallet->id, 'name' => $wallet->name])
            ->values()
            ->all();
    }

    /**
     * Called from the keypad. Returns ['ok' => true] or ['ok' => false, 'message' => '...'].
     *
     * @param string          $amount     e.g. "75.5"
     * @param int|string|null $categoryId
     * @param string|null     $context    e.g. "Lunch" (ignored unless it is one of the category's buttons)
     * @param int|string|null $walletId   optional
     */
    public function save(string $amount, $categoryId, ?string $context = null, $walletId = null): array
    {
        $userId   = Auth::id();
        $walletId = $walletId ?: null;

        $validator = Validator::make(
            [
                'amount'      => $amount,
                'category_id' => $categoryId,
                'wallet_id'   => $walletId,
            ],
            [
                'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999.99', 'decimal:0,2'],

                'category_id' => [
                    'required',
                    Rule::exists('categories', 'id')->where(
                        fn ($query) => $query->where(
                            fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $userId)
                        )
                    ),
                ],

                'wallet_id' => ['nullable', Rule::exists('wallets', 'id')->where('user_id', $userId)],
            ],
            [
                'amount.required'    => 'Enter an amount first.',
                'amount.numeric'     => 'Enter an amount first.',
                'amount.min'         => 'Enter an amount first.',
                'amount.max'         => 'That amount is too large.',
                'amount.decimal'     => 'Use at most 2 decimal places.',
                'category_id.required' => 'Pick a category.',
                'category_id.exists'   => 'Pick a category.',
                'wallet_id.exists'     => 'That wallet no longer exists. Pick another one.',
            ]
        );

        if ($validator->fails()) {
            return ['ok' => false, 'message' => $validator->errors()->first()];
        }

        $category = Category::findOrFail($categoryId);

        // Only accept a context that really is one of this category's buttons.
        $allowed = ($this->contexts[$category->category_name] ?? []);
        $context = in_array($context, $allowed, true) ? $context : null;

        // Expenses need a title, so the context ("Lunch") or else the category name is used.
        $title = $context ?? $category->category_name;

        DB::transaction(function () use ($userId, $walletId, $category, $title, $amount) {
            $expense = Expense::create([
                'user_id'      => $userId,
                'wallet_id'    => $walletId,
                'description'  => $title,
                'amount'       => $amount,
                'expense_date' => now()->toDateString(),
                'notes'        => null,
            ]);

            $expense->items()->create([
                'category_id'     => $category->id,
                'description'     => $title,
                'amount'          => $amount,
                'category_source' => 'manual',
            ]);

            app(WalletService::class)->charge($walletId, (float) $amount);
        });

        // Tells the dashboard (and the wallets card) to refresh their numbers.
        $this->dispatch('expense-saved');

        return ['ok' => true];
    }

    public function render()
    {
        return view('livewire.dashboard.quick-expense');
    }
}