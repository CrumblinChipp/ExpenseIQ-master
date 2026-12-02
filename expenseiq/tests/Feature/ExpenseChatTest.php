<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\ExpenseItem;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletDeposit;
use App\Services\AI\ExpenseContextBuilder;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExpenseChatInsightsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    private function makeUser(string $email = 'nicoletest@gmail.com'): User
    {
        return User::create([
            'first_name'   => 'nicole',
            'last_name'    => 'rafols',
            'email'        => $email,
            'password'     => bcrypt('Nicoletest123_'),
            'is_onboarded' => true,
        ]);
    }

    /** @param array<int, array{0: string, 1: string, 2: float}> $items [category name, item description, amount] */
    private function addPurchase(User $user, string $description, array $items, ?string $date = null): void
    {
        $expense = Expense::create([
            'user_id'      => $user->id,
            'description'  => $description,
            'amount'       => collect($items)->sum(fn ($item) => $item[2]),
            'expense_date' => $date ?? now()->toDateString(),
        ]);

        foreach ($items as [$category, $name, $amount]) {
            ExpenseItem::create([
                'expense_id'  => $expense->id,
                'category_id' => Category::where('category_name', $category)->value('id'),
                'description' => $name,
                'amount'      => $amount,
            ]);
        }
    }

    #[Test]
    public function money_section_has_wallets_income_and_what_is_left(): void
    {
        $user = $this->makeUser();

        Wallet::create(['user_id' => $user->id, 'name' => 'Cash', 'type' => 'cash', 'balance' => 500]);
        Wallet::create(['user_id' => $user->id, 'name' => 'GCash', 'type' => 'ewallet', 'balance' => 1500]);

        WalletDeposit::create([
            'user_id' => $user->id, 'wallet_id' => null, 'amount' => 3000,
            'source' => 'Salary', 'deposited_on' => now()->toDateString(),
        ]);
        WalletDeposit::create([
            'user_id' => $user->id, 'wallet_id' => null, 'amount' => 500,
            'source' => null, 'deposited_on' => now()->toDateString(),
        ]);

        $this->addPurchase($user, 'Grocery run', [['Grocery', 'Rice', 1000]]);

        $money = app(ExpenseContextBuilder::class)->build($user->id)['money'];

        $this->assertEquals(2000.0, $money['money_on_hand']);
        $this->assertCount(2, $money['wallets']);
        $this->assertTrue($money['income_recorded']);
        $this->assertEquals(3500.0, $money['income_this_month']);
        $this->assertSame('Salary', $money['income_by_source_this_month'][0]['source']);
        $this->assertSame('Unspecified', $money['income_by_source_this_month'][1]['source']);
        $this->assertEquals(2500.0, $money['income_minus_spending_this_month']); // 3500 - 1000
        $this->assertEquals(71.4, $money['saved_percent_of_income_this_month']);
        $this->assertEquals(3500.0, array_values($money['income_last_6_months'])[5]); // current month is last
    }

    #[Test]
    public function income_is_marked_as_not_recorded_when_the_user_never_added_money(): void
    {
        $user = $this->makeUser();

        $money = app(ExpenseContextBuilder::class)->build($user->id)['money'];

        $this->assertFalse($money['income_recorded']);
        $this->assertEquals(0.0, $money['income_this_month']);
        $this->assertNull($money['saved_percent_of_income_this_month']);
    }

    #[Test]
    public function patterns_show_pace_weekdays_trends_and_frequent_items(): void
    {
        $user = $this->makeUser();

        $this->addPurchase($user, 'Cafe', [['Food & Drinks', 'Coffee', 100]]);
        $this->addPurchase($user, 'Cafe again', [['Food & Drinks', 'Coffee', 120]]);
        $this->addPurchase($user, 'Grab ride', [['Transportation', 'Grab to work', 80]]);

        $patterns = app(ExpenseContextBuilder::class)->build($user->id)['patterns'];

        // This month's pace
        $this->assertSame(1, $patterns['this_month_pace']['days_with_spending']);
        $this->assertEquals(300.0, $patterns['this_month_pace']['busiest_day']['amount']);
        $this->assertEquals(round(300 / now()->day, 2), $patterns['this_month_pace']['average_per_day']);

        // Weekdays: everything was spent today
        $this->assertSame(now()->format('l'), $patterns['weekday_spending_last_90_days']['highest_day']);
        $this->assertCount(7, $patterns['weekday_spending_last_90_days']['by_day']);

        // Last 14 days: today is the last entry
        $days = $patterns['last_14_days'];
        $this->assertCount(14, $days);
        $this->assertEquals(300.0, end($days));

        // Category trend: 6 months per category, current month last
        $trend = $patterns['category_trend_last_6_months'];
        $this->assertCount(6, $trend['months']);
        $this->assertSame('Food & Drinks', $trend['categories'][0]['category']);
        $this->assertEquals(220.0, $trend['categories'][0]['monthly'][5]);

        // Frequent items: coffee was bought twice
        $coffee = collect($patterns['frequent_items_last_6_months'])->firstWhere('item', 'Coffee');
        $this->assertSame(2, $coffee['times']);
        $this->assertEquals(220.0, $coffee['total']);
    }

    #[Test]
    public function category_change_compares_this_month_with_last_month(): void
    {
        $user = $this->makeUser();

        $this->addPurchase($user, 'Lunch', [['Food & Drinks', 'Lunch', 300]]);
        $this->addPurchase(
            $user,
            'Lunch last month',
            [['Food & Drinks', 'Lunch', 200]],
            now()->startOfMonth()->subMonthNoOverflow()->toDateString()
        );

        $change = app(ExpenseContextBuilder::class)->build($user->id)['patterns']['category_change_vs_last_month'];

        $food = collect($change)->firstWhere('category', 'Food & Drinks');

        $this->assertEquals(300.0, $food['this_month']);
        $this->assertEquals(200.0, $food['last_month']);
        $this->assertEquals(50.0, $food['change_percent']);
    }

    #[Test]
    public function money_and_patterns_never_include_other_users_data(): void
    {
        $user  = $this->makeUser();
        $other = $this->makeUser('other@gmail.com');

        Wallet::create(['user_id' => $other->id, 'name' => 'SECRET-WALLET', 'type' => 'bank', 'balance' => 99999]);
        WalletDeposit::create([
            'user_id' => $other->id, 'wallet_id' => null, 'amount' => 88888,
            'source' => 'SECRET-SOURCE', 'deposited_on' => now()->toDateString(),
        ]);
        $this->addPurchase($other, 'SECRET-PURCHASE', [['Grocery', 'SECRET-ITEM', 7777]]);

        $context = app(ExpenseContextBuilder::class)->build($user->id);
        $json    = json_encode($context);

        $this->assertStringNotContainsString('SECRET', $json);
        $this->assertEquals(0.0, $context['money']['money_on_hand']);
        $this->assertEquals(0.0, $context['money']['income_this_month']);
        $this->assertEquals(0.0, $context['this_month']['total_spent']);
    }
}
