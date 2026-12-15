<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** L-01: one list engine for shopping, plain and checklist lists. */
    public function up(): void
    {
        Schema::create('lists', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title');
            $table->string('type')->default('plain'); // shopping | plain | checklist
            $table->date('date')->nullable(); // e.g. Songs — Sun 14 Dec
            $table->boolean('pinned')->default(false);
            $table->boolean('archived')->default(false);
            $table->foreignUlid('paid_from')->nullable()->constrained('accounts'); // last "whose money" account
            $table->string('last_mode')->nullable(); // mine | mine_owed | held_account | none
            $table->foreignUlid('person_id')->nullable()->constrained(); // who pays back, for mine_owed
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('list_items', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('list_id')->constrained();
            $table->string('text');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('checked')->default(false);
            $table->unsignedInteger('quantity')->nullable();
            $table->unsignedBigInteger('unit_price')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('list_items');
        Schema::dropIfExists('lists');
    }
};
