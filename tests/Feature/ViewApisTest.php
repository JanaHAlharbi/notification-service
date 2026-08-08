<?php

namespace Tests\Feature;

use App\Models\Delivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\CreatesSourceSystems;
use Tests\TestCase;

class ViewApisTest extends TestCase
{
    use RefreshDatabase, CreatesSourceSystems;

    public function test_health_check_endpoint_works(): void
    {
        $this->getJson('/api/health')->assertStatus(200)->assertJsonPath('status', 'ok');
    }

    public function test_can_view_an_event_and_its_deliveries(): void
    {
        Mail::fake();

        $this->createActiveSourceSystem('good-key');
        $this->seedTaskAssignedTemplates();

        $create = $this->withHeaders(['X-API-Key' => 'good-key'])->postJson('/api/v1/events', [
            'event_id' => 'evt-view-1',
            'event_type' => 'task_assigned',
            'recipients' => ['alice@example.com'],
            'channels' => ['in_app', 'email'],
            'data' => ['task_title' => 'Viewable task'],
        ]);

        $eventId = $create->json('event.id');

        $show = $this->getJson("/api/v1/events/{$eventId}");
        $show->assertStatus(200)->assertJsonCount(2, 'deliveries');
    }

    public function test_can_view_a_single_delivery(): void
    {
        $this->createActiveSourceSystem('good-key');
        $this->seedTaskAssignedTemplates();

        $this->withHeaders(['X-API-Key' => 'good-key'])->postJson('/api/v1/events', [
            'event_id' => 'evt-view-2',
            'event_type' => 'task_assigned',
            'recipients' => ['alice@example.com'],
            'channels' => ['in_app'],
            'data' => ['task_title' => 'Delivery view'],
        ]);

        $delivery = Delivery::first();

        $this->getJson("/api/v1/deliveries/{$delivery->id}")
            ->assertStatus(200)
            ->assertJsonPath('status', Delivery::STATUS_SENT);
    }
}
