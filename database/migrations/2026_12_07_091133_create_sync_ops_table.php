<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Every outbox op the phone has pushed, keyed by its client ULID, so a replay returns the stored result. */
    public function up(): void
    {
        Schema::create('sync_ops', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('action');
            $table->string('status'); // ok | rejected
            $table->json('response');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_ops');
    }
};
