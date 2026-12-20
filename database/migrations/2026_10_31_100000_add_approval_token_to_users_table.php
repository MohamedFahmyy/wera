<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'approval_token')) {
            Schema::table('users', function (Blueprint $table) {
                // sha256 of the one-time token a new seller's app keeps to sign in once the shop is approved
                $table->string('approval_token', 64)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'approval_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['approval_token']);
                $table->dropColumn('approval_token');
            });
        }
    }
};
