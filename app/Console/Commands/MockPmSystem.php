<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Mock Project Management source system (Section 6).
 *
 * Simulates a PM tool sending one of its 3 event types - `task_assigned`,
 * `comment_added`, or `sprint_started` - via --event-type.
 * Run: php artisan mock:pm-system
 */
class MockPmSystem extends Command
{
    protected $signature = 'mock:pm-system
        {--recipient=Ghala@example.com : Fake recipient user}
        {--event-type=task_assigned : One of: task_assigned, comment_added, sprint_started}
        {--channels=in_app,email : Comma separated channels}
        {--simulate-failure : Ask the fake email provider to fail this send}
        {--event-id= : Override the event_id (defaults to a random one, i.e. NOT a retry)}';

    protected $description = 'Send a fake PM-system event (task_assigned, comment_added, or sprint_started)';

    /**
     * @return array<string, mixed>
     */
    private function sampleData(string $eventType): array
    {
        return match ($eventType) {
            'task_assigned' => [
                'task_title' => 'Fix login page bug',
                'project_name' => 'Idaratech Internal Systems',
                'due_date' => now()->addDays(3)->toDateString(),
            ],
            'comment_added' => [
                'task_title' => 'Fix login page bug',
                'comment_author' => 'Noura Al-Harbi',
                'comment_text' => 'Can we double check the error handling here?',
            ],
            'sprint_started' => [
                'sprint_name' => 'Sprint 12',
                'start_date' => now()->toDateString(),
                'end_date' => now()->addDays(14)->toDateString(),
            ],
            default => throw new \InvalidArgumentException("Unknown event type for mock:pm-system: {$eventType}"),
        };
    }

    public function handle(): int
    {
        $baseUrl = rtrim(env('NOTIFICATION_SERVICE_URL', 'http://localhost:8000'), '/');
        $apiKey = env('PM_SYSTEM_API_KEY', 'mock-pm-system-key-local-dev-only');
        $eventType = $this->option('event-type');

        if (! in_array($eventType, ['task_assigned', 'comment_added', 'sprint_started'], true)) {
            $this->error("Invalid --event-type '{$eventType}'. Must be one of: task_assigned, comment_added, sprint_started.");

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
