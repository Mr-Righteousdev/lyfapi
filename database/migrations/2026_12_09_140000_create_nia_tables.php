<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** N-01: Nia's conversations, settings and action log, plus app-wide settings (H-03 renames). */
    public function up(): void
    {
        Schema::create('nia_conversations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title')->nullable();
            $table->timestamps();
        });

        Schema::create('nia_messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('conversation_id')->constrained('nia_conversations')->cascadeOnDelete();
            $table->string('role'); // user | assistant | tool
            $table->text('content')->nullable();
            $table->json('tool_calls')->nullable(); // assistant: [{id, name, arguments}]
            $table->string('tool_call_id')->nullable(); // tool: which call this answers
            $table->foreignUlid('action_log_id')->nullable(); // tool: the action it ran (for the card)
            $table->timestamps();
        });

        Schema::create('nia_action_log', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('conversation_id')->nullable()->constrained('nia_conversations')->nullOnDelete();
            $table->string('action');
            $table->json('input');
            $table->json('output')->nullable();
            $table->string('status'); // done | pending | cancelled | failed | undone
            $table->json('undo')->nullable(); // recorded model changes + balance deltas
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary(); // e.g. nia.base_url, lifeos.app_name
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'nia_action_log', 'nia_messages', 'nia_conversations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
