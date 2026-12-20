<?php

namespace App\Jobs;

use App\Models\CustomerNotificationLog;
use App\Models\Shop;
use App\Services\SellerNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class SendSellerNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(
        public int $logId,
        public int $shopId,
        public string $title,
        public string $body,
        public ?string $url = null,
        public array $whatsappVariables = [],
        public array $channels = ['in_app', 'push', 'whatsapp'],
    ) {}

    public function handle(): void
    {
        $log = CustomerNotificationLog::find($this->logId);
        $shop = Shop::find($this->shopId);

        if ($log && $shop && $log->status === 'queued') {
            SellerNotifier::deliver($log, $shop, $this->title, $this->body, $this->url, $this->whatsappVariables, $this->channels);
        }
    }

    public function failed(\Throwable $e): void
    {
        CustomerNotificationLog::whereKey($this->logId)->update(['status' => 'failed']);
    }
}
