<?php

namespace App\Console\Commands;

use App\Models\CustomerNotificationLog;
use Illuminate\Console\Command;

class CustomerAutomationStatsCommand extends Command
{
    protected $signature = 'customer:automation-stats {--days=7}';

    protected $description = 'Sent / queued / failed customer automation messages per type';

    public function handle(): int
    {
        $rows = CustomerNotificationLog::query()
            ->where('created_at', '>=', now()->subDays((int) $this->option('days')))
            ->selectRaw('type, status, count(*) as total')
            ->groupBy('type', 'status')
            ->orderBy('type')
            ->get()
            ->map(fn ($r) => [$r->type, $r->status, $r->total]);

        $this->table(['Type', 'Status', 'Count'], $rows);

        return self::SUCCESS;
    }
}
