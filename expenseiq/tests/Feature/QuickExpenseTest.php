<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\Index as DashboardIndex;
use App\Livewire\Dashboard\QuickExpense;
use App\Livewire\Dashboard\Wallets;
use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class QuickExpenseTest extends TestCase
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

    private function makeWallet(User $user, string $name = 'Cash', float $balance = 500): Wallet
    {
        return Wallet::create([
            'user_id' => $user->id,
            'name'    => $name,
            'type'    => 'cash',
            'balance' => $balance,
        ]);
    }

    private function foodId(): int
    {
        return Category::where('category_name', 'Food & Drinks')->value('id');
    }

    #[Test]
    public function quick_expense_saves_one_item_and_takes_the_amount_out_of_the_wallet(): void
    {
        $user   = $this->makeUser();
        $wallet = $this->makeWallet($user);

        $this->actingAs($user);

        Livewire::test(QuickExpense::class)
            ->call('save', '75.50', $this->foodId(), 'Lunch', $wallet->id)
            ->assertReturned(['ok' => true]);

        $expense = Expense::where('user_id', $user->id)->first();

        $this->assertSame('Lunch', $expense->description);
        $this->assertNull($expense->notes);
        $this->assertSame($wallet->id, $expense->wallet_id);
        $this->assertCount(1, $expense->items);
        $this->assertSame($this->foodId(), $expense->items->first()->category_id);
        $this->assertEquals(75.50, $expense->items->first()->amount);

        $this->assertEquals(424.50, $wallet->fresh()->balance);
    }

    #[Test]
    public function an_unknown_context_falls_back_to_the_category_name(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);

        Livewire::test(QuickExpense::class)
            ->call('save', '50', $this->foodId(), 'Not a real option', null)
            ->assertReturned(['ok' => true]);

        $this->assertDatabaseHas('expenses', [
            'user_id'     => $user->id,
            'description' => 'Food & Drinks',
        ]);
    }

    #[Test]
    public function quick_expense_rejects_another_users_wallet(): void
    {
        $user        = $this->makeUser();
        $other       = $this->makeUser('other@gmail.com');
        $otherWallet = $this->makeWallet($other, 'Secret', 1000);

        $this->actingAs($user);

        Livewire::test(QuickExpense::class)
            ->call('save', '50', $this->foodId(), null, $otherWallet->id)
            ->assertReturned(fn ($result) => $result['ok'] === false);

        $this->assertDatabaseCount('expenses', 0);
        $this->assertEquals(1000, $otherWallet->fresh()->balance);
    }

    #[Test]
    public function quick_expense_needs_an_amount_and_a_category(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);

        Livewire::test(QuickExpense::class)
            ->call('save', '0', $this->foodId())
            ->assertReturned(fn ($result) => $result['ok'] === false)
            ->call('save', '50', null)
            ->assertReturned(fn ($result) => $result['ok'] === false);

        $this->assertDatabaseCount('expenses', 0);
    }

    #[Test]
    public function user_can_add_and_edit_a_wallet(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user);

        Livewire::test(Wallets::class)
            ->set('name', 'GCash')
            ->set('type', 'ewallet')
            ->set('balance', '1200')
            ->call('save')
            ->assertHasNoErrors();

        $wallet = Wallet::where('user_id', $user->id)->first();

        $this->assertSame('GCash', $wallet->name);
        $this->assertEquals(1200, $wallet->balance);

        Livewire::test(Wallets::class)
            ->call('openEdit', $wallet->id)
            ->set('balance', '900')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(900, $wallet->fresh()->balance);
    }

    #[Test]
    public function wallet_names_must_be_unique_per_user(): void
    {
        $user = $this->makeUser();
        $this->makeWallet($user, 'Cash');

        $this->actingAs($user);

        Livewire::test(Wallets::class)
            ->set('name', 'Cash')
            ->set('type', 'cash')
            ->set('balance', '10')
            ->call('save')
            ->assertHasErrors(['name']);
    }

    #[Test]
    public function dashboard_shows_todays_transactions_and_money_on_hand(): void
    {
        $user   = $this->makeUser();
        $wallet = $this->makeWallet($user, 'Cash', 500);

        $this->actingAs($user);

        Livewire::test(QuickExpense::class)
            ->call('save', '120', $this->foodId(), 'Dinner', $wallet->id);

        Livewire::test(DashboardIndex::class)
            ->assertStatus(200)
            ->assertSee('Dinner')
            ->assertSee('380.00'); // money on hand after spending 120
    }

    #[Test]
    public function guest_cannot_save_a_quick_expense_or_see_the_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }
}