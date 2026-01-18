<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\DB;

class WebhookProcessor
{
    public function __construct(private BankWebhookParser $parser)
    {
    }

    public function process(WebhookEvent $event): void
    {
        if ($event->processed_at) {
            return;
        }

        $transactionsData = $this->parser->parse($event->bank, $event->payload);

        DB::transaction(function () use ($transactionsData, $event) {
            foreach ($transactionsData as $data) {
                Transaction::updateOrCreate(
                    [
                        'bank' => $data['bank'],
                        'reference' => $data['reference'],
                    ],
                    $data
                );
            }

            $event->processed_at = now();
            $event->save();
        });
    }
}
