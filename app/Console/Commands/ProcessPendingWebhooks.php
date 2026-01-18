<?php

namespace App\Console\Commands;

use App\Models\WebhookEvent;
use App\Services\WebhookProcessor;
use Illuminate\Console\Command;

class ProcessPendingWebhooks extends Command
{
    protected $signature = 'webhooks:process-pending';

    protected $description = 'Process all stored webhook events that have not been processed yet.';

    public function handle(WebhookProcessor $processor): int
    {
        WebhookEvent::whereNull('processed_at')
            ->orderBy('id')
            ->chunkById(100, function ($events) use ($processor) {
                foreach ($events as $event) {
                    $processor->process($event);
                }
            });

        $this->info('Pending webhook events processed.');

        return self::SUCCESS;
    }
}
