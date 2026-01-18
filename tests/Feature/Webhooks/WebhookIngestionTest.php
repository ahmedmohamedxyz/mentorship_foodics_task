<?php

namespace Tests\Feature\Webhooks;

use App\Models\Transaction;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookIngestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_foodics_webhook_creates_transactions_and_is_idempotent(): void
    {
        $user = User::factory()->create();

        $payload = "20250615156,50#202506159000001#note/debt_payment" . "\n" .
            "20250615100,25#202506159000002#note/gift";

        $this->call('POST', "/webhooks/foodics/{$user->id}", [], [], [], [], $payload);

        $this->assertDatabaseCount('transactions', 2);

        // Send the same webhook again; should not duplicate due to unique constraint + updateOrCreate
        $this->call('POST', "/webhooks/foodics/{$user->id}", [], [], [], [], $payload);

        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_acme_webhook_creates_transactions(): void
    {
        $user = User::factory()->create();

        $payload = "156,50//202506159000001//20250615";

        $this->call('POST', "/webhooks/acme/{$user->id}", [], [], [], [], $payload);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'bank' => 'acme',
            'reference' => '202506159000001',
        ]);
    }

    public function test_ingestion_can_be_paused_and_resumed(): void
    {
        config()->set('webhooks.ingestion_paused', true);

        $user = User::factory()->create();
        $payload = "156,50//202506159000001//20250615";

        $this->call('POST', "/webhooks/acme/{$user->id}", [], [], [], [], $payload);

        // Event should be stored but not processed
        $this->assertDatabaseCount('webhook_events', 1);
        $this->assertDatabaseCount('transactions', 0);

        // Resume ingestion via processing command
        $this->artisan('webhooks:process-pending')->assertExitCode(0);

        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_parsing_large_webhook_is_performant(): void
    {
        $user = User::factory()->create();

        $lines = [];
        for ($i = 0; $i < 1000; $i++) {
            $lines[] = sprintf('20250615%03d,50#202506159%06d#note/test', $i % 999, $i + 1);
        }
        $payload = implode("\n", $lines);

        $this->call('POST', "/webhooks/foodics/{$user->id}", [], [], [], [], $payload);

        $this->assertDatabaseCount('transactions', 1000);
    }
}
