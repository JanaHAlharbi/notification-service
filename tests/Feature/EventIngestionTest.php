<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\NotificationEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesSourceSystems;
use Tests\TestCase;

class EventIngestionTest extends TestCase
{
    use RefreshDatabase, CreatesSourceSystems;

    public function test_request_without_api_key_is_rejected(): void
    {
        $response = $this->postJson('/api/v1/events', ['event_id' => 'e1']);

        $response->assertStatus(401)->assertJsonPath('error', 'missing_api_key');
    }

    public function test_request_with_invalid_api_key_is_rejected(): void
    {
        $response = $this->withHeaders(['X-API-Key' => 'not-a-real-key'])
            ->postJson('/api/v1/events', ['event_id' => 'e1']);

        $response->assertStatus(401)->assertJsonPath('error', 'invalid_api_key');
    }

    public function test_inactive_source_system_is_rejected(): void
    {
        $this->createActiveSourceSystem('inactive-key', active: false);

        $response = $this->withHeaders(['X-API-Key' => 'inactive-key'])
            ->postJson('/api/v1/events', ['event_id' => 'e1']);

        $response->assertStatus(403)->assertJsonPath('error', 'inactive_source_system');
    }

    public function test_invalid_payload_is_rejected_with_field_errors(): void
    {
        $this->createActiveSourceSystem('good-key');

        $response = $this->withHeaders(['X-API-Key' => 'good-key'])
            ->postJson('/api/v1/events', [
                'event_id' => 'e1',
                // missing event_type, recipients, channels, data
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['event_type', 'recipients', 'channels', 'data']);
    }

    public function test_valid_event_is_stored_and_returns_201(): void
    {
        $this->createActiveSourceSystem('good-key');
        $this->seedTaskAssignedTemplates();

        $response = $this->withHeaders(['X-API-Key' => 'good-key'])
            ->postJson('/api/v1/events', [
                'event_id' => 'evt-100',
                'event_type' => 'task_assigned',
                'recipients' => ['alice@example.com'],
                'channels' => ['in_app'],
                'data' => ['task_title' => 'Write tests'],
            ]);

        $response->assertStatus(201)->assertJsonPath('duplicate', false);
        $this->assertDatabaseHas('notification_events', ['event_id' => 'evt-100']);
    }

    public function test_unknown_channel_is_rejected_by_validation(): void
    {
        $this->createActiveSourceSystem('good-key');

        $response = $this->withHeaders(['X-API-Key' => 'good-key'])
            ->postJson('/api/v1/events', [
                'event_id' => 'evt-101',
                'event_type' => 'task_assigned',
                'recipients' => ['alice@example.com'],
                'channels' => ['carrier_pigeon'],
                'data' => ['task_title' => 'Write tests'],
            ]);

        $response->assertStatus(422)->assertJsonValidationErrors(['channels.0']);
    }
}
