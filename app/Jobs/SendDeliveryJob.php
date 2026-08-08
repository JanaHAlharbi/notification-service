<?php

namespace App\Jobs;

use App\Models\Delivery;
use App\Services\Providers\ProviderManager;
use App\Services\TemplateRenderer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Foundation\Bus\Dispatchable;
use Throwable;

/**
 * Sends exactly ONE delivery (one recipient x one channel).
 *
 * R-7: this always runs on the queue/worker, never inline in the HTTP
 * request - the API only ever creates rows and dispatches this job.
 *
 * R-9: retries are handled by Laravel's queue retry mechanism ($tries +
 * backoff()). After the final attempt fails, failed() marks the delivery
 * dead_letter and keeps the last error message for inspection.
 */
class SendDeliveryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public function __construct(public int $deliveryId)
    {
        $this->tries = (int) config('notifications.retry.max_attempts', 5);
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return config('notifications.retry.backoff', [10, 30, 60, 120, 300]);
    }

    public function handle(ProviderManager $providers, TemplateRenderer $renderer): void
    {
        $delivery = Delivery::with('event')->find($this->deliveryId);

        if (! $delivery) {
            Log::warning('send_delivery_job.missing_delivery', ['delivery_id' => $this->deliveryId]);

            return;
        }

        if (in_array($delivery->status, [Delivery::STATUS_SENT, Delivery::STATUS_DEAD_LETTER], true)) {
            // Already finished (e.g. a stale retry). Nothing to do.
            return;
        }

        $delivery->update(['status' => Delivery::STATUS_PROCESSING]);

        try {
            $rendered = $renderer->render(
                $delivery->event->event_type,
                $delivery->channel,
                $delivery->event->payload
            );

            $providers->resolve($delivery->channel)->send($delivery, $rendered);

            $delivery->update([
                'status' => Delivery::STATUS_SENT,
                'sent_at' => now(),
                'rendered_subject' => $rendered['subject'],
                'rendered_body' => $rendered['body'],
                'last_error' => null,
            ]);
        } catch (Throwable $e) {
            $delivery->update([
                'status' => Delivery::STATUS_FAILED,
                'attempts' => $delivery->attempts + 1,
                'last_error' => $e->getMessage(),
            ]);

            // Re-throw so Laravel's queue worker applies $tries/backoff().
            // If this was the final attempt, failed() below runs next.
            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        Delivery::where('id', $this->deliveryId)->update([
            'status' => Delivery::STATUS_DEAD_LETTER,
            'last_error' => $e->getMessage(),
        ]);

        Log::error('send_delivery_job.permanently_failed', [
            'delivery_id' => $this->deliveryId,
            'error' => $e->getMessage(),
        ]);
    }
}
