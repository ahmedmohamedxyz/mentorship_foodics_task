<?php

namespace App\Events;

use App\Models\WebhookEvent;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WebhookReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(public WebhookEvent $event)
    {
    }
}
