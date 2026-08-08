<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Mock Project Management source system (Section 6).
 *
 * Simulates a PM tool sending a `task_assigned` event whenever a task is
 * assigned to someone. Run: php artisan mock:pm-system
 */
class MockPmSystem extends Command
{
    protected $signature = 'mock:pm-system
        {--recipient=alice@example.com : Fake recipient user}
        {--channels=in_app,email : Comma separated channels}
        {--simulate-failure : Ask the fake email provider to fail this send}
        {--event-id= : Override the event_id (defaults to a random one, i.e. NOT a retry)}';

    protected $description = 'Send a fake task_assigned event, as if from a project management system';

    public function handle(): int
    {
        $baseUrl = rtrim(env('NOTIFICATION_SERVICE_URL', 'http://localhost:8000'), '/');
        $apiKey = env('PM_SYSTEM_API_KEY', 'mock-pm-system-key-local-dev-only');

        $payload = [
            'event_id' => $this->option('event-id') ?: (string) Str::uuid(),
            'event_type' => 'task_assigned',
            'recipients' => [$this->option('recipient')],
            'channels' => explode(',', $this->option('channels')),
            'data' => [
                'task_title' => 'Design the delivery retry policy',
                'project_name' => 'Notification Fanout Service',
                'due_date' => now()->addDays(3)->toDateString(),
            ],
        ];

        if ($this->option('simulate-failure')) {
            $payload['simulate_failure'] = true;
        }

        $this->info("POST {$baseUrl}/api/v1/events (mock-pm-system)");
        $this->line(json_encode($payload, JSON_PRETTY_PRINT));

        $response = Http::withHeaders(['X-API-Key' => $apiKey])
            ->post("{$baseUrl}/api/v1/events", $payload);

        $this->line('');
        $this->info("Response [{$response->status()}]:");
        $this->line(json_encode($response->json(), JSON_PRETTY_PRINT));

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }
}
