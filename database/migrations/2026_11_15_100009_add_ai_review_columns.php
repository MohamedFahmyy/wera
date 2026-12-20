<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // AI pre-check before approval: verdict, issues, suggested category, hash of what was checked.
            $table->json('ai_review')->nullable();
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->string('priority', 10)->nullable()->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ai_summary')->nullable();
            // Suggested reply for the admin to edit and send; never sent on its own.
            $table->text('ai_draft')->nullable();
            $table->timestamp('ai_triaged_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('ai_review');
        });

        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropIndex(['priority']);
            $table->dropColumn(['priority', 'ai_summary', 'ai_draft', 'ai_triaged_at']);
        });
    }
};
