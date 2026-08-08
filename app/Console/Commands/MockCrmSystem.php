<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Mock CRM source system (Section 6).
 *
 * Simulates a CRM sending one of its 2 event types - `deal_lost` or
 * `deal_won` - via --event-type. Run: php artisan mock:crm-system
 */
class MockCrmSystem extends Command
{
    protected $signature = 'mock:crm-system
        {--recipient=sales.bob@example.com : Fake recipient user}
        {--event-type=deal_lost : One of: deal_lost, deal_won}
        {--channels=in_app,email : Comma separated channels}
        {--simulate-failure : Ask the fake email provider to fail this send}
        {--event-id= : Override the event_id (defaults to a random one, i.e. NOT a retry)}';

    protected $description = 'Send a fake CRM-system event (deal_lost or deal_won)';

    /**
     * @return array<string, mixed>
     */
    private function sampleData(string $eventType): array
    {
        return match ($eventType) {
            'deal_lost' => [
                'deal_name' => 'Retail POS Rollout',
                'company_name' => 'Basma Retail',
                'lost_reason' => 'Chose a competitor',
            ],
            'deal_won' => [
                'deal_name' => 'Annual Store Supply Contract',
                'company_name' => 'Panda',
                'deal_value' => '18,000 SAR',
            ],
            default => throw new \InvalidArgumentException("Unknown event type for mock:crm-system: {$eventType}"),
        };
    }

    public function handle(): int
    {
        $baseUrl = rtrim(env('NOTIFICATION_SERVICE_URL', 'http://localhost:8000'), '/');
        $apiKey = env('CRM_SYSTEM_API_KEY', 'mock-crm-system-key-local-dev-only');
        $eventType = $this->option('event-type');

        if (! in_array($eventType, ['deal_lost', 'deal_won'], true)) {
            $this->error("Invalid --event-type '{$eventType}'. Must be one of: deal_lost, deal_won.");

            return self::FAILURE;
        }

        $payload = [
            'event_id' => $this->option('event-id') ?: (string) Str::uuid(),
            'event_type' => $eventType,
            'recipients' => [$this->option('recipient')],
            'channels' => explode(',', $this->option('channels')),
            'data' => $this->sampleData($eventType),
        ];

        if ($this->option('simulate-failure')) {
            $payload['simulate_failure'] = true;
        }

        $this->info("POST {$baseUrl}/api/v1/events (mock-crm-system)");
        $this->line(json_encode($payload, JSON_PRETTY_PRINT));

        $response = Http::withHeaders(['X-API-Key' => $apiKey])
            ->post("{$baseUrl}/api/v1/events", $payload);

        $this->line('');
        $this->info("Response [{$response->status()}]:");
        $this->line(json_encode($response->json(), JSON_PRETTY_PRINT));

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}
