<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Wallet;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OnboardingController extends Controller
{
    // ---------------------------------------------------------- Step 1: about you

    public function step1()
    {
        return view('onboarding.step1', [
            'user'        => Auth::user(),
            'occupations' => config('onboarding.occupations'),
            'sources'     => config('onboarding.income_sources'),
        ]);
    }

    public function saveStep1(Request $request)
    {
        $data = $request->validate([
            'nickname'         => ['required', 'string', 'max:255'],
            'age'              => ['required', 'integer', 'between:13,120'],
            'occupation'       => ['required', 'string', 'max:60'],
            'income_sources'   => ['required', 'array', 'min:1'],
            'income_sources.*' => ['string', Rule::in(config('onboarding.income_sources'))],
        ], [
            'age.required'            => 'Please enter your age.',
            'age.integer'             => 'Age must be a whole number.',
            'age.between'             => 'Enter an age between 13 and 120.',
            'occupation.required'     => 'Tell us what you do (student, nurse, freelancer...).',
            'income_sources.required' => 'Pick at least one place your money comes from.',
            'income_sources.min'      => 'Pick at least one place your money comes from.',
        ]);

        Auth::user()->update($data);

        return redirect()->route('welcome.step2');
    }

    // ---------------------------------------------------------- Step 2: first wallet

    public function step2()
    {
        return view('onboarding.step2', ['types' => Wallet::TYPES]);
    }

    public function saveStep2(Request $request)
    {
        $userId = Auth::id();

        $request->merge(['name' => Str::squish((string) $request->input('name'))]);

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:40', Rule::unique('wallets', 'name')->where('user_id', $userId)],
            'type'    => ['required', Rule::in(array_keys(Wallet::TYPES))],
            'balance' => ['required', 'numeric', 'between:0,9999999'],
        ], [
            'name.required'    => 'Give your wallet a name, like Cash or GCash.',
            'name.unique'      => 'You already have a wallet with that name.',
            'balance.required' => 'Enter how much is in it now (0 is fine).',
            'balance.numeric'  => 'Enter how much is in it now (0 is fine).',
            'balance.between'  => 'Enter an amount of 0 or more.',
        ]);

        Wallet::create($data + ['user_id' => $userId]);

        return redirect()->route('welcome.step3');
    }

    // ---------------------------------------------------------- Step 3: first expense

    public function step3()
    {
        $userId = Auth::id();

        return view('onboarding.step3', [
            'categories' => Category::visibleTo($userId)->orderBy('category_name')->get(),
            'wallets'    => Wallet::where('user_id', $userId)->orderBy('id')->get(),
        ]);
    }

    /** Saved like a Quick expense: one expense with ONE item, charged to the chosen wallet. */
    public function saveStep3(Request $request)
    {
        $userId = Auth::id();

        $data = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->where(
                    fn ($query) => $query->where(
                        fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $userId)
                    )
                ),
            ],
            'amount'    => ['required', 'numeric', 'min:0.01', 'max:9999999.99', 'decimal:0,2'],
            'wallet_id' => ['nullable', Rule::exists('wallets', 'id')->where('user_id', $userId)],
        ], [
            'title.required'       => 'What did you spend on? (for example Lunch)',
            'category_id.required' => 'Pick a category.',
            'category_id.exists'   => 'Pick a category.',
            'amount.required'      => 'Enter an amount.',
            'amount.numeric'       => 'Enter an amount.',
            'amount.min'           => 'The amount must be more than zero.',
            'amount.decimal'       => 'Use at most 2 decimal places.',
        ]);

        DB::transaction(function () use ($data, $userId) {
            $expense = Expense::create([
                'user_id'      => $userId,
                'wallet_id'    => $data['wallet_id'] ?? null,
                'description'  => $data['title'],
                'amount'       => $data['amount'],
                'expense_date' => now()->toDateString(),
                'notes'        => null,
            ]);

            $expense->items()->create([
                'category_id'     => $data['category_id'],
                'description'     => $data['title'],
                'amount'          => $data['amount'],
                'category_source' => 'manual',
            ]);

            app(WalletService::class)->charge($expense->wallet_id, (float) $data['amount']);
        });

        return redirect()->route('welcome.step4');
    }

    // ---------------------------------------------------------- Step 4: all set

    public function step4()
    {
        return view('onboarding.step4');
    }

    public function finish()
    {
        $user = Auth::user();

        $user->is_onboarded = true;
        $user->save();

        return redirect()->route('dashboard');
    }
}