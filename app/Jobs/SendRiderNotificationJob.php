<?php

namespace App\Jobs;

use App\Models\CustomerNotificationLog;
use App\Services\RiderNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class SendRiderNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(
        public int $logId,
        public string $title,
        public string $body,
        public ?string $url = null,
        public array $whatsappVariables = [],
        public array $channels = ['in_app', 'push', 'whatsapp'],
        public string $appType = 'info',
    ) {}

    public function handle(): void
    {
        $log = CustomerNotificationLog::find($this->logId);

        if ($log && $log->status === 'queued') {
            RiderNotifier::deliver($log, $this->title, $this->body, $this->url, $this->whatsappVariables, $this->channels, $this->appType);
        }
    }

    public function failed(\Throwable $e): void
    {
        CustomerNotificationLog::whereKey($this->logId)->update(['status' => 'failed']);
    }
}
