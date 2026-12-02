<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::create([
            'first_name'   => 'nicole',
            'last_name'    => 'rafols',
            'email'        => 'nicoletest@gmail.com',
            'password'     => bcrypt('Nicoletest123_'),
            'is_onboarded' => false,
        ]);
    }

    #[Test]
    public function onboarding_pages_render(): void
    {
        $this->seed(CategorySeeder::class);
        $this->actingAs($this->makeUser());

        foreach (['welcome.step1', 'welcome.step2', 'welcome.step3', 'welcome.step4'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    #[Test]
    public function step_one_saves_nickname_age_occupation_and_income_sources(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/welcome', [
            'nickname'       => 'Cole',
            'age'            => 21,
            'occupation'     => 'Student',
            'income_sources' => ['Allowance', 'Freelance'],
        ])->assertRedirect(route('welcome.step2'));

        $user->refresh();

        $this->assertSame('Cole', $user->nickname);
        $this->assertEquals(21, $user->age);
        $this->assertSame('Student', $user->occupation);
        $this->assertSame(['Allowance', 'Freelance'], $user->income_sources);
    }

    #[Test]
    public function step_one_requires_every_field(): void
    {
        $this->actingAs($this->makeUser())
            ->post('/welcome', ['nickname' => 'Cole'])
            ->assertSessionHasErrors(['age', 'occupation', 'income_sources']);
    }

    #[Test]
    public function step_two_creates_a_wallet_and_rejects_duplicate_names(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $payload = ['name' => 'Cash', 'type' => 'cash', 'balance' => '500'];

        $this->post('/welcome/wallet', $payload)->assertRedirect(route('welcome.step3'));

        $this->assertDatabaseHas('wallets', ['user_id' => $user->id, 'name' => 'Cash']);

        $this->post('/welcome/wallet', $payload)->assertSessionHasErrors('name');
    }

    #[Test]
    public function step_three_saves_the_first_expense_and_charges_the_wallet(): void
    {
        $this->seed(CategorySeeder::class);

        $user   = $this->makeUser();
        $wallet = Wallet::create(['user_id' => $user->id, 'name' => 'Cash', 'type' => 'cash', 'balance' => 500]);
        $food   = Category::where('category_name', 'Food & Drinks')->value('id');

        $this->actingAs($user)->post('/welcome/expense', [
            'title'       => 'Lunch',
            'category_id' => $food,
            'amount'      => '75.50',
            'wallet_id'   => $wallet->id,
        ])->assertRedirect(route('welcome.step4'));

        $expense = Expense::where('user_id', $user->id)->first();

        $this->assertSame($wallet->id, $expense->wallet_id);
        $this->assertCount(1, $expense->items);
        $this->assertEquals(424.50, $wallet->fresh()->balance);
    }

    #[Test]
    public function finishing_marks_the_user_as_onboarded(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->post('/welcome/finish')->assertRedirect(route('dashboard'));

        $this->assertTrue((bool) $user->fresh()->is_onboarded);
    }

    #[Test]
    public function a_finished_tour_is_remembered_once(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user);

        $this->post('/tour/dashboard/seen')->assertNoContent();
        $this->post('/tour/dashboard/seen')->assertNoContent();

        $this->assertSame(['dashboard'], $user->fresh()->tours_seen);

        $this->post('/tour/not-a-page/seen')->assertNotFound();
    }
}