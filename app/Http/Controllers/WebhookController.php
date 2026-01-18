<?php

namespace App\Http\Controllers;

use App\Events\WebhookReceived;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;

class WebhookController extends Controller
{

    public function handle(string $bank, User $user, Request $request)
    {
        $payload = $request->getContent();

        $event = WebhookEvent::create([
            'bank' => strtolower($bank),
            'payload' => $payload,
        ]);

        WebhookReceived::dispatch($event);

        return response()->json(['status' => 'accepted']);
    }
}
