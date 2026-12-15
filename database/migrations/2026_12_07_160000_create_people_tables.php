<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** M-08: people and who owes whom. */
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('phone')->nullable(); // matched against MoMo SMS recipients (M-09)
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('accounts', function (Blueprint $table) {
            $table->foreignUlid('person_id')->nullable()->constrained(); // whose money a `held` account is
        });

        Schema::create('ious', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('person_id')->constrained();
            $table->string('direction'); // they_owe_me | i_owe_them
            $table->unsignedBigInteger('amount');
            $table->unsignedBigInteger('paid')->default(0); // sum of iou_payments, kept here so the phone needn't sync payments
            $table->string('reason');
            $table->date('occurred_on');
            $table->foreignUlid('transaction_id')->nullable()->constrained(); // the money that moved when it was opened
            $table->string('status')->default('open'); // open | partly_paid | settled | forgiven
            $table->date('remind_on')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('iou_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('iou_id')->constrained();
            $table->unsignedBigInteger('amount');
            $table->date('paid_on');
            $table->foreignUlid('transaction_id')->nullable()->constrained();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iou_payments');
        Schema::dropIfExists('ious');
        Schema::table('accounts', fn (Blueprint $table) => $table->dropConstrainedForeignId('person_id'));
        Schema::dropIfExists('people');
    }
};
