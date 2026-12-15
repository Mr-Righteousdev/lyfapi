<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** T-01: tasks and the quick-capture inbox. */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title');
            $table->text('notes')->nullable();
            $table->dateTime('due_at')->nullable()->index();
            $table->dateTime('remind_at')->nullable();
            $table->string('repeat_rule')->nullable(); // RRULE subset: FREQ=DAILY|WEEKLY|MONTHLY|YEARLY;INTERVAL=n
            $table->string('status')->default('open'); // open | done
            $table->string('source')->default('manual'); // manual | mum | capture | nia | rent
            $table->nullableUlidMorphs('related'); // tenant, unit, bill, list…
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('captures', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->text('raw_text');
            $table->string('origin')->default('typed'); // share_sheet | voice | typed | sms
            $table->string('status')->default('new'); // new | converted | dismissed
            $table->string('converted_to_type')->nullable();
            $table->string('converted_to_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('captures');
        Schema::dropIfExists('tasks');
    }
};
