<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A wallet is somewhere the user keeps money (cash, bank, GCash...).
     * "balance" is what the user currently has in it. Expenses that pick a wallet
     * subtract from it (see App\Services\WalletService).
     *
     * expenses.wallet_id is nullable: old expenses, and expenses saved without
     * choosing a wallet, simply don't touch any balance.
     *
     * MySQL cannot undo schema changes if a migration stops halfway, so both up()
     * and down() check what actually exists before changing it. That way a
     * half-finished run (or rollback) can simply be run again.
     */
    public function up(): void
    {
        if (! Schema::hasTable('wallets')) {
            Schema::create('wallets', function (Blueprint $table) {
                $table->id();

                $table->foreignId('user_id')
                    ->constrained()
                    ->cascadeOnDelete();

                $table->string('name', 40);

                // cash | bank | ewallet | card
                $table->string('type', 10)->default('cash');

                $table->decimal('balance', 12, 2)->default(0);

                $table->timestamps();

                // A user cannot have two wallets with the same name.
                $table->unique(['user_id', 'name']);
            });
        }

        if (! Schema::hasColumn('expenses', 'wallet_id')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->foreignId('wallet_id')
                    ->nullable()
                    ->after('user_id')
                    ->constrained()
                    ->nullOnDelete(); // deleting a wallet keeps the expense history
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('expenses', 'wallet_id')) {

            // Only drop the foreign key if it is really there, then drop the column.
            $hasForeignKey = collect(Schema::getForeignKeys('expenses'))
                ->contains(fn ($foreignKey) => $foreignKey['columns'] === ['wallet_id']);

            Schema::table('expenses', function (Blueprint $table) use ($hasForeignKey) {
                if ($hasForeignKey) {
                    $table->dropForeign(['wallet_id']);
                }
            });

            Schema::table('expenses', function (Blueprint $table) {
                $table->dropColumn('wallet_id');
            });
        }

        Schema::dropIfExists('wallets');
    }
};