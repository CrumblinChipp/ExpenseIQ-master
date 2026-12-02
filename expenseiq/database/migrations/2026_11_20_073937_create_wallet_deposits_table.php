<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row every time the user adds money to a wallet (salary, allowance, a gift...).
     * Together with the expenses table this is the "money in" side of the data,
     * ready for charts such as income vs spending, or income by source.
     *
     * Editing a wallet's balance by hand (Edit wallet) is a correction, not income,
     * so it does not create a row here.
     *
     * Like the wallets migration, it checks what exists first so it can be run again
     * after a half-finished attempt.
     */
    public function up(): void
    {
        if (Schema::hasTable('wallet_deposits')) {
            return;
        }

        Schema::create('wallet_deposits', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            // Deleting a wallet keeps its deposit history (wallet_id becomes NULL).
            $table->foreignId('wallet_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->decimal('amount', 12, 2);

            // Where the money came from, e.g. "Salary" (free text, optional)
            $table->string('source', 60)->nullable();

            // The day the money was added (same idea as expenses.expense_date)
            $table->date('deposited_on');

            $table->timestamps();

            // Speeds up "income per month" style queries.
            $table->index(['user_id', 'deposited_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_deposits');
    }
};