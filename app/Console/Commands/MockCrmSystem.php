<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Mock CRM source system (Section 6).
 *
 * Simulates a CRM sending a `lead_assigned` event whenever a new lead is
 * assigned to a sales employee. Run: php artisan mock:crm-system
 */
class MockCrmSystem extends Command
{
    protected $signature = 'mock:crm-system
        {--recipient=sales.bob@example.com : Fake recipient user}
        {--channels=in_app,email : Comma separated channels}
        {--simulate-failure : Ask the fake email provider to fail this send}
        {--event-id= : Override the event_id (defaults to a random one, i.e. NOT a retry)}';

    protected $description = 'Send a fake lead_assigned event, as if from a CRM system';

    public function handle(): int
    {
        $baseUrl = rtrim(env('NOTIFICATION_SERVICE_URL', 'http://localhost:8000'), '/');
        $apiKey = env('CRM_SYSTEM_API_KEY', 'mock-crm-system-key-local-dev-only');

        $payload = [
            'event_id' => $this->option('event-id') ?: (string) Str::uuid(),
            'event_type' => 'lead_assigned',
            'recipients' => [$this->option('recipient')],
            'channels' => explode(',', $this->option('channels')),
            'data' => [
                'lead_name' => 'Acme Test Corp',
                'company_name' => 'Acme Test Corp',
                'contact_email' => 'contact@acme-test.example.com',
            ],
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
