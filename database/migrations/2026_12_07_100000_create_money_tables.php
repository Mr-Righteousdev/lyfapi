<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** M-01. Money is whole UGX (bigint). IDs are ULIDs made on the phone. */
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('type'); // cash | momo_mtn | momo_airtel | bank | held
            $table->bigInteger('balance')->default(0);
            $table->boolean('counts_as_mine')->default(true); // false for `held` (someone else's money)
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->string('type')->default('expense'); // expense | income
            $table->unsignedBigInteger('monthly_budget')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->constrained();
            $table->foreignUlid('category_id')->nullable()->constrained();
            $table->unsignedBigInteger('amount'); // always positive; `type` gives the direction
            $table->string('type'); // expense | income | transfer | lent | repaid
            $table->string('note')->nullable();
            $table->dateTime('occurred_at')->index();
            $table->string('source')->default('manual'); // manual | sms | shopping_list | nia
            $table->string('external_ref')->nullable()->unique(); // MoMo transaction ID, for dedupe
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('recurring_bills', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->unsignedBigInteger('amount');
            $table->foreignUlid('category_id')->nullable()->constrained();
            $table->foreignUlid('account_id')->nullable()->constrained(); // where auto_log pays from
            $table->string('cadence'); // monthly | weekly | custom
            $table->date('next_due_on');
            $table->unsignedSmallInteger('remind_days_before')->default(1);
            $table->boolean('auto_log')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_bills');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('accounts');
    }
};
