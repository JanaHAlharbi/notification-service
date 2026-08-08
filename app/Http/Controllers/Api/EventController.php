<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreNotificationEventRequest;
use App\Jobs\SendDeliveryJob;
use App\Models\Delivery;
use App\Models\NotificationEvent;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    /**
     * List recent events with their deliveries - used by the dashboard.
     */
    public function index(Request $request): JsonResponse
    {
        $events = NotificationEvent::with('deliveries')
            ->orderByDesc('id')
            ->paginate((int) $request->query('per_page', 20));

        return response()->json($events);
    }

    /**
     * R-2/R-3/R-4: receive an event, validate it, store it durably, and
     * fan it out into per-recipient/per-channel delivery jobs.
     */
    public function store(StoreNotificationEventRequest $request): JsonResponse
    {
        $sourceSystem = $request->attributes->get('source_system');
        $validated = $request->validated();

        // --- R-3 Idempotency -------------------------------------------
        // Same source system + same event_id = same logical event. If we
        // have already seen it, return the existing result instead of
        // creating duplicate deliveries.
        $existing = NotificationEvent::where('source_system_id', $sourceSystem->id)
            ->where('event_id', $validated['event_id'])
            ->first();

        if ($existing) {
            return $this->eventResponse($existing, duplicate: true, status: 200);
        }

        $payload = array_merge($validated['data'], array_filter([
            'simulate_failure' => $validated['simulate_failure'] ?? null,
            'simulate_failure_recipients' => $validated['simulate_failure_recipients'] ?? null,
        ], fn ($v) => $v !== null));

        try {
            $event = DB::transaction(function () use ($sourceSystem, $validated, $payload) {
                $event = NotificationEvent::create([
                    'source_system_id' => $sourceSystem->id,
                    'event_id' => $validated['event_id'],
                    'event_type' => $validated['event_type'],
                    'recipients' => $validated['recipients'],
                    'channels' => $validated['channels'],
                    'payload' => $payload,
                    'status' => 'received',
                ]);

                // --- R-4 Fanout ---------------------------------------------
                // one event x N recipients x M channels = N*M deliveries,
                // each tracked and retried independently.
                $deliveryIds = [];

                foreach ($validated['recipients'] as $recipient) {
                    foreach ($validated['channels'] as $channel) {
                        $delivery = Delivery::create([
                            'notification_event_id' => $event->id,
                            'recipient' => $recipient,
                            'channel' => $channel,
                            'status' => Delivery::STATUS_PENDING,
                        ]);
                        $deliveryIds[] = $delivery->id;
                    }
                }

                $event->update(['status' => 'fanned_out']);

                return [$event, $deliveryIds];
            });

            [$event, $deliveryIds] = $event;

            // Dispatch AFTER the transaction commits so a queue worker
            // picking the job up immediately always sees the delivery row.
            foreach ($deliveryIds as $deliveryId) {
                SendDeliveryJob::dispatch($deliveryId);
            }

            return $this->eventResponse($event->fresh('deliveries'), duplicate: false, status: 201);
        } catch (QueryException $e) {
            // Race condition: two identical requests arrived concurrently
            // and both passed the "does it exist" check above. The unique
            // DB constraint on (source_system_id, event_id) is the real
            // guard - fall back to it gracefully.
            $existing = NotificationEvent::where('source_system_id', $sourceSystem->id)
                ->where('event_id', $validated['event_id'])
                ->first();

            if ($existing) {
                return $this->eventResponse($existing, duplicate: true, status: 200);
            }

            throw $e;
        }
    }

    public function show(NotificationEvent $event): JsonResponse
    {
        return $this->eventResponse($event->load('deliveries'), duplicate: false, status: 200);
    }

    private function eventResponse(NotificationEvent $event, bool $duplicate, int $status): JsonResponse
    {
        return response()->json([
            'duplicate' => $duplicate,
            'event' => [
                'id' => $event->id,
                'event_id' => $event->event_id,
                'event_type' => $event->event_type,
                'status' => $event->status,
                'recipients' => $event->recipients,
                'channels' => $event->channels,
                'created_at' => $event->created_at,
            ],
            'deliveries' => $event->deliveries->map(fn (Delivery $d) => [
                'id' => $d->id,
                'recipient' => $d->recipient,
                'channel' => $d->channel,
                'status' => $d->status,
                'attempts' => $d->attempts,
                'last_error' => $d->last_error,
                'sent_at' => $d->sent_at,
            ]),
        ], $status);
    }
}