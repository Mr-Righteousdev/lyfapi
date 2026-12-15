<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** R-01: Mum's properties. Rent is her money, so it never touches my accounts. */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('units', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('property_id')->constrained();
            $table->string('label');
            $table->unsignedBigInteger('monthly_rent');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tenants', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('unit_id')->constrained();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->date('move_in_on');
            $table->unsignedTinyInteger('rent_due_day')->default(1);
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('rent_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('tenant_id')->constrained();
            $table->string('period', 7); // YYYY-MM
            $table->unsignedBigInteger('amount_paid');
            $table->date('paid_on');
            $table->string('note')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('utility_bills', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('unit_id')->constrained();
            $table->string('type'); // water | power
            $table->string('period', 7);
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('status')->default('unchecked'); // unchecked | checked | paid
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        foreach (['utility_bills', 'rent_payments', 'tenants', 'units', 'properties'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
