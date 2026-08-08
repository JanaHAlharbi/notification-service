<?php

namespace Tests\Feature;

use App\Jobs\SendDeliveryJob;
use App\Models\Delivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\CreatesSourceSystems;
use Tests\TestCase;

class FanoutTest extends TestCase
{
    use RefreshDatabase, CreatesSourceSystems;

    public function test_one_event_fans_out_into_recipients_times_channels_deliveries(): void
    {
        Queue::fake();

        $this->createActiveSourceSystem('good-key');
        $this->seedTaskAssignedTemplates();

        $response = $this->withHeaders(['X-API-Key' => 'good-key'])->postJson('/api/v1/events', [
            'event_id' => 'evt-fanout-1',
            'event_type' => 'task_assigned',
            'recipients' => ['alice@example.com', 'bob@example.com'],
            'channels' => ['in_app', 'email'],
            'data' => ['task_title' => 'Fan out correctly'],
        ]);

        $response->assertStatus(201);

        // 2 recipients x 2 channels = 4 deliveries
        $this->assertSame(4, Delivery::count());
        Queue::assertPushed(SendDeliveryJob::class, 4);

        $pairs = Delivery::query()->get(['recipient', 'channel'])
            ->map(fn ($d) => $d->recipient.':'.$d->channel)->sort()->values()->all();

        $this->assertEquals([
            'alice@example.com:email',
            'alice@example.com:in_app',
            'bob@example.com:email',
            'bob@example.com:in_app',
        ], $pairs);
    }
}
