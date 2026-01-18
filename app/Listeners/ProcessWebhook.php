<?php

namespace App\Listeners;

use App\Events\WebhookReceived;
use App\Services\WebhookProcessor;
use Illuminate\Contracts\Queue\ShouldQueue;

class ProcessWebhook implements ShouldQueue
{
    public function __construct(private WebhookProcessor $processor)
    {
    }

    public function handle(WebhookReceived $event): void
    {
        if (!config('webhooks.webhook_process_paused')) {
            $this->processor->process($event->event);
        }
    }
}
