<?php

namespace App\Jobs;

use App\Models\CustomerNotificationLog;
use App\Services\CustomerNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendCustomerNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $logId,
        public string $title,
        public string $body,
        public ?string $url = null,
        public array $whatsappVariables = [],
        public ?string $whatsappText = null,
    ) {}

    public function handle(): void
    {
        $log = CustomerNotificationLog::find($this->logId);

        if ($log && $log->status === 'queued') {
            CustomerNotifier::deliver($log, $this->title, $this->body, $this->url, $this->whatsappVariables, $this->whatsappText);
        }
    }

    public function failed(\Throwable $e): void
    {
        CustomerNotificationLog::whereKey($this->logId)->update(['status' => 'failed']);
    }
}
