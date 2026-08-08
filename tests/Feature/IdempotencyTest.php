<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\NotificationEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\CreatesSourceSystems;
use Tests\TestCase;

class IdempotencyTest extends TestCase
{
    use RefreshDatabase, CreatesSourceSystems;

    public function test_sending_the_same_event_id_twice_does_not_duplicate_it(): void
    {
        Mail::fake();

        $this->createActiveSourceSystem('good-key');
        $this->seedTaskAssignedTemplates();

        $payload = [
            'event_id' => 'evt-idempotent-1',
            'event_type' => 'task_assigned',
            'recipients' => ['alice@example.com'],
            'channels' => ['in_app', 'email'],
            'data' => ['task_title' => 'Ship the MVP'],
        ];

        $first = $this->withHeaders(['X-API-Key' => 'good-key'])->postJson('/api/v1/events', $payload);
        $first->assertStatus(201)->assertJsonPath('duplicate', false);

        $second = $this->withHeaders(['X-API-Key' => 'good-key'])->postJson('/api/v1/events', $payload);
        $second->assertStatus(200)->assertJsonPath('duplicate', true);

        $this->assertSame(1, NotificationEvent::where('event_id', 'evt-idempotent-1')->count());
        // 1 recipient x 2 channels = 2 deliveries, NOT 4.
        $this->assertSame(2, Delivery::count());
    }

    public function test_same_event_id_from_different_source_systems_is_not_a_duplicate(): void
    {
        $this->createActiveSourceSystem('pm-key');
        $this->createActiveSourceSystem('crm-key');
        $this->seedTaskAssignedTemplates();

        $payload = [
            'event_id' => 'evt-shared-id',
            'event_type' => 'task_assigned',
            'recipients' => ['alice@example.com'],
            'channels' => ['in_app'],
            'data' => ['task_title' => 'Shared ID across systems'],
        ];

        $this->withHeaders(['X-API-Key' => 'pm-key'])->postJson('/api/v1/events', $payload)
            ->assertStatus(201);

        $this->withHeaders(['X-API-Key' => 'crm-key'])->postJson('/api/v1/events', $payload)
            ->assertStatus(201);

        $this->assertSame(2, NotificationEvent::where('event_id', 'evt-shared-id')->count());
    }
}
