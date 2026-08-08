<?php

namespace Tests\Feature;

use App\Jobs\SendDeliveryJob;
use App\Models\Delivery;
use App\Models\NotificationEvent;
use App\Models\SourceSystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesSourceSystems;
use Tests\TestCase;

/**
 * R-9: retries. We exercise SendDeliveryJob::handle() directly (rather
 * than via the sync queue, which does not actually retry) to prove the
 * attempt-counting and final dead_letter transition work as designed.
 */
class RetryPolicyTest extends TestCase
{
    use RefreshDatabase, CreatesSourceSystems;

    public function test_failed_delivery_increments_attempts_and_records_last_error(): void
    {
        $sourceSystem = $this->createActiveSourceSystem('good-key');
        // No template seeded -> render() always throws -> deterministic failure.
        $event = NotificationEvent::create([
            'source_system_id' => $sourceSystem->id,
            'event_id' => 'evt-retry-1',
            'event_type' => 'task_assigned',
            'recipients' => ['alice@example.com'],
            'channels' => ['in_app'],
            'payload' => ['task_title' => 'x'],
            'status' => 'fanned_out',
        ]);

        $delivery = Delivery::create([
            'notification_event_id' => $event->id,
            'recipient' => 'alice@example.com',
            'channel' => 'in_app',
            'status' => Delivery::STATUS_PENDING,
        ]);

        $job = new SendDeliveryJob($delivery->id);

        try {
            $job->handle(app(\App\Services\Providers\ProviderManager::class), app(\App\Services\TemplateRenderer::class));
            $this->fail('Expected the job to throw because no template exists.');
        } catch (\Throwable $e) {
            // expected - the job re-throws so the real queue can retry.
        }

        $delivery->refresh();
        $this->assertSame(1, $delivery->attempts);
        $this->assertSame(Delivery::STATUS_FAILED, $delivery->status);
        $this->assertNotNull($delivery->last_error);
    }

    public function test_failed_method_marks_delivery_as_dead_letter_after_exhausting_retries(): void
    {
        $sourceSystem = $this->createActiveSourceSystem('good-key');
        $event = NotificationEvent::create([
            'source_system_id' => $sourceSystem->id,
            'event_id' => 'evt-retry-2',
            'event_type' => 'task_assigned',
            'recipients' => ['alice@example.com'],
            'channels' => ['in_app'],
            'payload' => ['task_title' => 'x'],
            'status' => 'fanned_out',
        ]);

        $delivery = Delivery::create([
            'notification_event_id' => $event->id,
            'recipient' => 'alice@example.com',
            'channel' => 'in_app',
            'status' => Delivery::STATUS_FAILED,
            'attempts' => 5,
            'last_error' => 'previous failure',
        ]);

        $job = new SendDeliveryJob($delivery->id);
        $job->failed(new \RuntimeException('final failure after retries'));

        $delivery->refresh();
        $this->assertSame(Delivery::STATUS_DEAD_LETTER, $delivery->status);
        $this->assertSame('final failure after retries', $delivery->last_error);
    }

    public function test_backoff_and_tries_match_configured_retry_policy(): void
    {
        $job = new SendDeliveryJob(1);

        $this->assertSame(config('notifications.retry.max_attempts'), $job->tries);
        $this->assertSame(config('notifications.retry.backoff'), $job->backoff());
    }
}
