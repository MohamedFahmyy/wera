<?php

namespace App\Jobs;

use App\Models\SupportTicket;
use App\Services\TicketAiAssistant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class TriageSupportTicketJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public int $ticketId) {}

    public function handle(): void
    {
        if ($ticket = SupportTicket::find($this->ticketId)) {
            TicketAiAssistant::triage($ticket);
        }
    }
}
