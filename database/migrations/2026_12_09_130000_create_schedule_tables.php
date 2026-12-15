<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** S-01 / S-07: weekly timetables, piano routines, live practice sessions and their logs. */
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name'); // Piano, Class, Choir
            $table->string('color')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('schedule_blocks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('schedule_id')->constrained();
            $table->string('title');
            $table->unsignedTinyInteger('weekday'); // 1 = Monday … 7 = Sunday
            $table->string('start_time', 5); // HH:MM
            $table->string('end_time', 5);
            $table->string('location')->nullable();
            $table->unsignedSmallInteger('remind_minutes_before')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('practice_routines', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('routine_parts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('routine_id')->constrained('practice_routines');
            $table->string('name');
            $table->unsignedSmallInteger('minutes');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('practice_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('routine_id')->nullable()->constrained('practice_routines');
            $table->foreignUlid('schedule_block_id')->nullable()->constrained();
            $table->dateTime('started_at')->index();
            $table->unsignedInteger('duration_minutes');
            $table->string('what_practiced')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('practice_log_parts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('practice_log_id')->constrained();
            $table->string('part_name');
            $table->unsignedSmallInteger('planned_minutes');
            $table->unsignedSmallInteger('actual_minutes');
            $table->timestamps();
            $table->softDeletes();
        });

        // The one live session. Times, not a ticking counter, so it survives the app being closed.
        Schema::create('practice_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('routine_id')->nullable()->constrained('practice_routines');
            $table->json('parts'); // [{name, planned_seconds, actual_seconds}]
            $table->unsignedSmallInteger('current')->default(0);
            $table->dateTime('started_at');
            $table->dateTime('part_started_at'); // shifted forward on resume, so pauses never count
            $table->dateTime('paused_at')->nullable();
            $table->string('status')->default('active'); // active | ended
            $table->foreignUlid('practice_log_id')->nullable()->constrained();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        foreach (['practice_sessions', 'practice_log_parts', 'practice_logs', 'routine_parts', 'practice_routines', 'schedule_blocks', 'schedules'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
