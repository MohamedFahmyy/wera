<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A cash submission is a bank deposit: which bank, the bank's transaction
     * id, a photo of the receipt, and the rider's own note. `reason` stays the
     * admin's reason when rejecting, so the two no longer overwrite each other.
     */
    public function up(): void
    {
        Schema::table('driver_cash_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('driver_cash_submissions', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('amount');
            }
            if (! Schema::hasColumn('driver_cash_submissions', 'transaction_id')) {
                $table->string('transaction_id')->nullable()->after('bank_name');
            }
            if (! Schema::hasColumn('driver_cash_submissions', 'receipt')) {
                $table->string('receipt')->nullable()->after('transaction_id');
            }
            if (! Schema::hasColumn('driver_cash_submissions', 'note')) {
                $table->text('note')->nullable()->after('receipt');
            }
            if (! Schema::hasColumn('driver_cash_submissions', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('approved_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('driver_cash_submissions', function (Blueprint $table) {
            foreach (['bank_name', 'transaction_id', 'receipt', 'note', 'reviewed_at'] as $column) {
                if (Schema::hasColumn('driver_cash_submissions', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
