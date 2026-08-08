<?php

namespace Tests\Feature;

use App\Jobs\SendDeliveryJob;
use App\Mail\DeliveryNotificationMail;
use App\Models\Delivery;
use App\Models\InAppNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\CreatesSourceSystems;
use Tests\TestCase;

/**
 * These run the queue synchronously (QUEUE_CONNECTION=sync in phpunit.xml)
 * so a delivery's full lifecycle - render, send, mark sent - happens
 * within the test.
 */
class DeliveryChannelsTest extends TestCase
{
    use RefreshDatabase, CreatesSourceSystems;

    public function test_in_app_delivery_creates_a_listable_notification(): void
    {
        $this->createActiveSourceSystem('good-key');
        $this->seedTaskAssignedTemplates();

        $this->withHeaders(['X-API-Key' => 'good-key'])->postJson('/api/v1/events', [
            'event_id' => 'evt-inapp-1',
            'event_type' => 'task_assigned',
            'recipients' => ['alice@example.com'],
            'channels' => ['in_app'],
            'data' => ['task_title' => 'Build the in-app channel'],
        ])->assertStatus(201);

        $delivery = Delivery::where('channel', 'in_app')->first();
        $this->assertSame(Delivery::STATUS_SENT, $delivery->status);

        $this->assertDatabaseHas('in_app_notifications', [
            'recipient' => 'alice@example.com',
            'body' => 'You have been assigned to task "Build the in-app channel".',
        ]);

        $listResponse = $this->getJson('/api/v1/users/alice@example.com/notifications');
        $listResponse->assertStatus(200)->assertJsonCount(1, 'data');
    }

    public function test_email_delivery_renders_and_marks_sent(): void
    {
        Mail::fake();

        $this->createActiveSourceSystem('good-key');
        $this->seedTaskAssignedTemplates();

        $this->withHeaders(['X-API-Key' => 'good-key'])->postJson('/api/v1/events', [
            'event_id' => 'evt-email-1',
            'event_type' => 'task_assigned',
            'recipients' => ['alice@example.com'],
            'channels' => ['email'],
            'data' => ['task_title' => 'Build the email channel'],
        ])->assertStatus(201);

        $delivery = Delivery::where('channel', 'email')->first();
        $this->assertSame(Delivery::STATUS_SENT, $delivery->status);
        $this->assertSame('Build the email channel just landed in your queue', $delivery->rendered_subject);

        Mail::assertSent(DeliveryNotificationMail::class, function ($mail) use ($delivery) {
            return $mail->hasTo($delivery->recipient)
                && $mail->rendered['subject'] === $delivery->rendered_subject;
        });
    }

    public function test_missing_template_fails_the_delivery_with_a_clear_error(): void
    {
        $this->createActiveSourceSystem('good-key');
        // Note: no templates seeded for "deal_lost".

        try {
            $this->withHeaders(['X-API-Key' => 'good-key'])->postJson('/api/v1/events', [
                'event_id' => 'evt-no-template-1',
                'event_type' => 'deal_lost',
                'recipients' => ['finance@example.com'],
                'channels' => ['in_app'],
                'data' => ['deal_name' => 'Test Deal'],
            ]);
        } catch (\Throwable $e) {
            // With QUEUE_CONNECTION=sync, a job failure re-throws into the
            // HTTP request itself. In real deployments the worker runs
            // separately, so this never surfaces to the API caller.
        }

        $delivery = Delivery::first();
        // With QUEUE_CONNECTION=sync and $tries=5, a persistent failure
        // (missing template will never succeed) exhausts retries within
        // the same request and lands as dead_letter.
        $this->assertSame(Delivery::STATUS_DEAD_LETTER, $delivery->status);
        $this->assertStringContainsString('No notification template is registered', $delivery->last_error);
    }
}