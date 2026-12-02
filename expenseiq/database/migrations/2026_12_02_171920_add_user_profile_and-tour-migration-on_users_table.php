<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('age')->nullable()->after('nickname');
            $table->string('occupation', 60)->nullable()->after('age');

            // e.g. ["Salary","Allowance"]
            $table->json('income_sources')->nullable()->after('occupation');

            // Pages whose tour was finished or skipped, e.g. ["dashboard","expenses"]
            $table->json('tours_seen')->nullable()->after('is_onboarded');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['age', 'occupation', 'income_sources', 'tours_seen']);
        });
    }
};