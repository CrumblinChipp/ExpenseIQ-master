<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\WalletDeposit;      // <- rename if your deposits model has a different name
use App\Models\Expense;
use App\Models\ExpenseItem;
use App\Models\User;
use App\Models\Wallet;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds ~6 months of realistic student expenses + income for ONE user.
 *
 * Run:   php artisan db:seed --class=ExpenseSeeder
 * Email: set USER_EMAIL below, or SEED_USER_EMAIL in .env, or you'll be asked.
 *
 * Re-running is safe: it first removes what a previous run created
 * (expenses tagged in `notes`, deposits with the two source labels below),
 * gives that money back to the wallet, then seeds again.
 */
class ExpenseSeeder extends Seeder
{
    /* ------------------------------------------------------------------
     |  Settings you may want to change
     * ------------------------------------------------------------------ */

    private const SEED         = 2026;   // same number => exactly the same data every run
    private const USER_EMAIL   = 'chomp@email.com';   // null => SEED_USER_EMAIL in .env => prompt
    private const WALLET_NAME  = null;   // null => user's first wallet ("Cash" is created if none)
    private const WALLET_TYPE  = 'cash'; // used only when a wallet has to be created

    private const MONTHS       = 6;      // how far back from the end date
    private const START_DATE   = null;   // 'YYYY-MM-DD' to override MONTHS
    private const END_DATE     = null;   // 'YYYY-MM-DD'; null => today

    private const CATEGORY_SOURCE  = 'manual';    // value for category_source
    private const SEED_TAG         = '[seeded]';  // written to expenses.notes so reruns can find them
    private const SOURCE_JOB       = 'Job';       // deposits.source labels (also used to find old seeds)
    private const SOURCE_ALLOWANCE = 'Allowance';

    /* ------------------------------------------------------------------
     |  Amounts: single number = fixed, [min, max] = random
     * ------------------------------------------------------------------ */

    private const JEEP_FARE       = 12;
    private const JEEP_TRIPS      = [2, 3];          // per weekday
    private const LUNCH_WEEKDAY   = [80, 130];       // Mon-Fri, once a day
    private const MEAL_WEEKEND    = [120, 200];      // Sat/Sun, lunch OR dinner
    private const GROCERIES       = [500, 1500];     // 1st and 16th
    private const HEALTH          = [1000, 2000];    // once a month, random day
    private const ELECTRIC        = [1000, 1500];    // 10th
    private const WATER           = [200, 400];      // 15th
    private const RENT            = 10000;           // 1st
    private const SNACKS          = [15, 80];
    private const SNACKS_PER_WEEK = [3, 5];
    private const ENTERTAINMENT   = [100, 500];
    private const ENTERTAINMENT_PER_MONTH = [2, 4];

    private const SALARY          = 15000;           // 1st and 16th
    private const ALLOWANCE       = 200;             // Mon-Fri

    /* ------------------------------------------------------------------
     |  Random descriptions
     * ------------------------------------------------------------------ */

    private const LUNCH_SCHOOL = [
        'Lunch - school canteen', 'Lunch - carinderia', 'Lunch - silog meal',
        'Lunch - chicken and rice', 'Lunch - pancit and rice', 'Lunch - fast food',
    ];
    private const LUNCH_WEEKEND = [
        'Lunch - eating out', 'Lunch - burger meal', 'Lunch - fast food',
        'Lunch - noodles and rice meal', 'Lunch - grilled meal',
    ];
    private const DINNER_WEEKEND = [
        'Dinner - eating out', 'Dinner - carinderia', 'Dinner - fast food',
        'Dinner - grilled meal', 'Dinner - ramen',
    ];
    private const SNACK_NAMES = [
        'Siomai', 'Milk tea', 'Fishball', 'Kwek-kwek', 'Banana cue', 'Turon',
        'Iced coffee', 'Chips', 'Biscuits', 'Hotdog sandwich', 'Ice cream',
        'Fries', 'Donut', 'Bottled water and bread',
    ];
    private const ENTERTAINMENT_NAMES = [
        'Movie ticket', 'Mobile game top-up', 'Streaming subscription share',
        'Arcade', 'Karaoke with friends', 'Bowling', 'Billiards',
        'Internet cafe', 'Online game credits', 'Hangout with friends',
    ];
    private const HEALTH_NAMES = [
        'Vitamins', 'Medicine', 'Doctor consultation', 'Dental check-up',
        'Eye check-up', 'Laboratory test', 'Dental cleaning',
    ];
    private const GROCERY_NAMES = [
        'Groceries - supermarket', 'Groceries - market and pantry', 'Groceries - household restock',
    ];

    private const CATEGORY_MAP = [
        'Transportation' => ['Transportation', 'Transport'],
        'Food'           => ['Food & Drinks', 'Food'],
        'Groceries'      => ['Grocery', 'Groceries'],
        'Health'         => ['Health'],
        'Housing'        => ['Housing'],
        'Snacks'         => ['Food & Drinks', 'Snacks'], // the app treats "Snack" as a Food & Drinks context
        'Entertainment'  => ['Entertainment'],
    ];

    private const LEGACY_CATEGORY_NAMES = ['Food', 'Groceries', 'Snacks'];

    private const CLEAN_OLD_DUPLICATES = true;


    /* ------------------------------------------------------------------ */

    public function run(): void
    {
        mt_srand(self::SEED);

        $user = $this->resolveUser();
        [$start, $end] = $this->resolveRange();

        DB::transaction(function () use ($user, $start, $end) {
            $wallet = $this->resolveWallet($user);

            $this->wipePreviousSeed($user);

            if (self::CLEAN_OLD_DUPLICATES) {
                $removed = $this->removeDuplicateCategories($user);
                $this->command?->info("Removed {$removed} unused duplicate categories.");
            }
            $categories = $this->resolveCategories($user);
            $expenses   = $this->buildExpenses($start, $end);
            $deposits   = $this->buildDeposits($start, $end);

            foreach ($deposits as $d) {
                WalletDeposit::create([
                    'user_id'      => $user->id,
                    'wallet_id'    => $wallet->id,
                    'amount'       => $d['amount'],
                    'source'       => $d['source'],
                    'deposited_on' => $d['date']->toDateString(),
                ]);
            }

            // One expense with exactly one item each, like the app's quick expense.
            foreach ($expenses as $e) {
                $categoryId = $categories[$e['category']]->id;

                $expense = Expense::create([
                    'user_id'                  => $user->id,
                    'wallet_id'                => $wallet->id,
                    'category_id'              => $categoryId,
                    'description'              => $e['description'],
                    'amount'                   => $e['amount'],
                    'expense_date'             => $e['date']->toDateString(),
                    'notes'                    => self::SEED_TAG,
                    'category_source'          => self::CATEGORY_SOURCE,
                    'ai_suggested_category_id' => null,
                    'ai_confidence'            => null,
                ]);

                ExpenseItem::create([
                    'expense_id'               => $expense->id,
                    'category_id'              => $categoryId,
                    'description'              => $e['description'],
                    'amount'                   => $e['amount'],
                    'category_source'          => self::CATEGORY_SOURCE,
                    'ai_suggested_category_id' => null,
                    'ai_confidence'            => null,
                ]);
            }

            $totalIn  = array_sum(array_column($deposits, 'amount'));
            $totalOut = array_sum(array_column($expenses, 'amount'));

            $wallet->increment('balance', $totalIn - $totalOut);

            $this->command?->info(sprintf(
                'Seeded %d expenses (%s) and %d deposits (%s) for %s, %s to %s. Wallet "%s" balance is now %s.',
                count($expenses),
                number_format($totalOut, 2),
                count($deposits),
                number_format($totalIn, 2),
                $user->email,
                $start->toDateString(),
                $end->toDateString(),
                $wallet->name,
                number_format((float) $wallet->fresh()->balance, 2)
            ));
        });
    }

    /* ------------------------------------------------------------------
     |  Setup helpers
     * ------------------------------------------------------------------ */

    private function resolveUser(): User
    {
        $email = self::USER_EMAIL
            ?: $this->command?->ask('Email of the user to seed expenses for?');

        $user = $email ? User::where('email', $email)->first() : null;

        if (! $user) {
            throw new \RuntimeException("No user found with email [{$email}].");
        }

        return $user;
    }

    private function resolveRange(): array
    {
        $end = self::END_DATE
            ? CarbonImmutable::parse(self::END_DATE)->startOfDay()
            : CarbonImmutable::today();

        // Snapped to the 1st of the month so the first month is a full one.
        $start = self::START_DATE
            ? CarbonImmutable::parse(self::START_DATE)->startOfDay()
            : $end->subMonthsNoOverflow(self::MONTHS)->startOfMonth();

        if ($start->gt($end)) {
            throw new \RuntimeException('START_DATE must not be after END_DATE.');
        }

        return [$start, $end];
    }

    private function resolveWallet(User $user): Wallet
    {
        if (self::WALLET_NAME) {
            return Wallet::firstOrCreate(
                ['user_id' => $user->id, 'name' => self::WALLET_NAME],
                ['type' => self::WALLET_TYPE, 'balance' => 0]
            );
        }

        return Wallet::where('user_id', $user->id)->orderBy('id')->first()
            ?? Wallet::create([
                'user_id' => $user->id,
                'name'    => 'Cash',
                'type'    => self::WALLET_TYPE,
                'balance' => 0,
            ]);
    }

    private function resolveCategories(User $user): array
    {
        // Shared categories first, so the app's own list wins over a user copy of the same name.
        $visible = Category::visibleTo($user->id)->get()
            ->sortBy(fn ($c) => $c->user_id === null ? 0 : 1)
            ->values();

        $resolved = [];

        foreach (self::CATEGORY_MAP as $key => $candidates) {
            $found = null;

            foreach ($candidates as $candidate) {
                $found = $visible->first(
                    fn ($c) => mb_strtolower($c->category_name) === mb_strtolower($candidate)
                );

                if ($found) {
                    break;
                }
            }

            // Only create one when nothing visible to the user matches.
            if (! $found) {
                $found = Category::create([
                    'user_id'       => $user->id,
                    'category_name' => $candidates[0],
                ]);

                $visible->push($found);
            }

            $resolved[$key] = $found;
        }

        return $resolved;
    }

    /** Removes unused user categories that duplicate a shared one. Returns how many were deleted. */
    private function removeDuplicateCategories(User $user): int
    {
        $names = Category::whereNull('user_id')->pluck('category_name')
            ->merge(self::LEGACY_CATEGORY_NAMES)
            ->map(fn ($name) => mb_strtolower($name))
            ->all();

        $removed = 0;

        Category::where('user_id', $user->id)->get()
            ->filter(fn ($c) => in_array(mb_strtolower($c->category_name), $names, true))
            ->filter(fn ($c) => ! ExpenseItem::where('category_id', $c->id)->exists()
                && ! Expense::where('category_id', $c->id)->exists())
            ->each(function ($c) use (&$removed) {
                $c->delete();
                $removed++;
            });

        return $removed;
    }

    /** Remove what an earlier run created and give the money back to the wallets. */
    private function wipePreviousSeed(User $user): void
    {
        $seededExpenses = fn () => Expense::where('user_id', $user->id)->where('notes', self::SEED_TAG);
        $seededDeposits = fn () => WalletDeposit::where('user_id', $user->id)
            ->whereIn('source', [self::SOURCE_JOB, self::SOURCE_ALLOWANCE]);

        $spent = $seededExpenses()->selectRaw('wallet_id, SUM(amount) AS total')->groupBy('wallet_id')->get();
        foreach ($spent as $row) {
            if ($row->wallet_id) {
                Wallet::whereKey($row->wallet_id)->increment('balance', (float) $row->total);
            }
        }

        $received = $seededDeposits()->selectRaw('wallet_id, SUM(amount) AS total')->groupBy('wallet_id')->get();
        foreach ($received as $row) {
            if ($row->wallet_id) {
                Wallet::whereKey($row->wallet_id)->decrement('balance', (float) $row->total);
            }
        }

        ExpenseItem::whereIn('expense_id', $seededExpenses()->select('id'))->delete();
        $seededExpenses()->delete();
        $seededDeposits()->delete();
    }

    /* ------------------------------------------------------------------
     |  Data generation
     * ------------------------------------------------------------------ */

    private function buildExpenses(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = [];

        // ---- Day by day -------------------------------------------------
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            if ($day->isWeekday()) {
                // Jeep to school: each trip is its own expense.
                $trips = mt_rand(self::JEEP_TRIPS[0], self::JEEP_TRIPS[1]);
                for ($i = 0; $i < $trips; $i++) {
                    $rows[] = $this->row($day, 'Transportation', 'Jeep to school', self::JEEP_FARE);
                }

                $rows[] = $this->row(
                    $day, 'Food', $this->pick(self::LUNCH_SCHOOL),
                    $this->amount(self::LUNCH_WEEKDAY, 5)
                );
            } else {
                // Weekend: one meal, either lunch or dinner.
                $pool = mt_rand(0, 1) ? self::LUNCH_WEEKEND : self::DINNER_WEEKEND;
                $rows[] = $this->row(
                    $day, 'Food', $this->pick($pool),
                    $this->amount(self::MEAL_WEEKEND, 5)
                );
            }

            // ---- Fixed calendar days ------------------------------------
            if ($day->day === 1) {
                $rows[] = $this->row($day, 'Housing', 'Rent', self::RENT);
            }
            if ($day->day === 10) {
                $rows[] = $this->row($day, 'Housing', 'Electric bill', $this->amount(self::ELECTRIC, 10));
            }
            if ($day->day === 15) {
                $rows[] = $this->row($day, 'Housing', 'Water bill', $this->amount(self::WATER, 10));
            }
            if ($day->day === 1 || $day->day === 16) {
                $rows[] = $this->row(
                    $day, 'Groceries', $this->pick(self::GROCERY_NAMES),
                    $this->amount(self::GROCERIES, 10)
                );
            }
        }

        // ---- Month by month: health + entertainment ---------------------
        for ($monthStart = $start->startOfMonth(); $monthStart->lte($end); $monthStart = $monthStart->addMonth()) {
            $days = $this->daysBetween(
                $monthStart->max($start),
                $monthStart->endOfMonth()->startOfDay()->min($end)
            );

            // Health: one random day in the month.
            $rows[] = $this->row(
                $days[mt_rand(0, count($days) - 1)], 'Health', $this->pick(self::HEALTH_NAMES),
                $this->amount(self::HEALTH, 10)
            );

            // Entertainment: 2-4 random days (scaled down for a partial month).
            $count = $this->scaledCount(
                self::ENTERTAINMENT_PER_MONTH, count($days), $monthStart->daysInMonth
            );
            shuffle($days);
            foreach (array_slice($days, 0, $count) as $day) {
                $rows[] = $this->row(
                    $day, 'Entertainment', $this->pick(self::ENTERTAINMENT_NAMES),
                    $this->amount(self::ENTERTAINMENT, 10)
                );
            }
        }

        // ---- Week by week: snacks ----------------------------------------
        for ($weekStart = $start->startOfWeek(); $weekStart->lte($end); $weekStart = $weekStart->addWeek()) {
            $days = $this->daysBetween(
                $weekStart->max($start),
                $weekStart->addDays(6)->min($end)
            );

            $count = $this->scaledCount(self::SNACKS_PER_WEEK, count($days), 7);
            shuffle($days);
            foreach (array_slice($days, 0, $count) as $day) {
                $rows[] = $this->row(
                    $day, 'Snacks', $this->pick(self::SNACK_NAMES),
                    $this->amount(self::SNACKS, 5)
                );
            }
        }

        // Oldest first so ids follow the calendar (PHP's sort is stable).
        usort($rows, fn ($a, $b) => $a['date']->getTimestamp() <=> $b['date']->getTimestamp());

        return $rows;
    }

    private function buildDeposits(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $rows = [];

        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            if ($day->day === 1 || $day->day === 16) {
                $rows[] = ['date' => $day, 'source' => self::SOURCE_JOB, 'amount' => self::SALARY];
            }
            if ($day->isWeekday()) {
                $rows[] = ['date' => $day, 'source' => self::SOURCE_ALLOWANCE, 'amount' => self::ALLOWANCE];
            }
        }

        return $rows;
    }

    /* ------------------------------------------------------------------
     |  Tiny utilities
     * ------------------------------------------------------------------ */

    private function row(CarbonImmutable $date, string $category, string $description, int $amount): array
    {
        return compact('date', 'category', 'description', 'amount');
    }

    private function pick(array $pool): string
    {
        return $pool[mt_rand(0, count($pool) - 1)];
    }

    /** Random whole-peso amount within [min, max], rounded to the nearest $step. */
    private function amount(array $range, int $step = 1): int
    {
        [$min, $max] = $range;
        $value = mt_rand($min, $max);

        if ($step > 1) {
            $value = (int) (round($value / $step) * $step);
        }

        return max($min, min($max, $value));
    }

    /** CarbonImmutable[] for every date from $from to $to, inclusive. */
    private function daysBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $days = [];
        for ($d = $from; $d->lte($to); $d = $d->addDay()) {
            $days[] = $d;
        }

        return $days;
    }

    /**
     * Random count in [min, max], scaled down when only part of the
     * week/month falls inside the date range.
     */
    private function scaledCount(array $range, int $availableDays, int $periodDays): int
    {
        $n = mt_rand($range[0], $range[1]);

        if ($availableDays >= $periodDays) {
            return $n;
        }

        return min($availableDays, (int) round($n * $availableDays / $periodDays));
    }
}