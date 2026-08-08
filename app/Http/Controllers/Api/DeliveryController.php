<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use Illuminate\Http\JsonResponse;

class DeliveryController extends Controller
{
    /**
     * R-8: expose the status/lifecycle of a single delivery, including its
     * last error if it failed, so a failure can be diagnosed.
     */
    public function show(Delivery $delivery): JsonResponse
    {
        return response()->json([
            'id' => $delivery->id,
            'notification_event_id' => $delivery->notification_event_id,
            'recipient' => $delivery->recipient,
            'channel' => $delivery->channel,
            'status' => $delivery->status,
            'attempts' => $delivery->attempts,
            'last_error' => $delivery->last_error,
            'rendered_subject' => $delivery->rendered_subject,
            'rendered_body' => $delivery->rendered_body,
            'sent_at' => $delivery->sent_at,
            'created_at' => $delivery->created_at,
            'updated_at' => $delivery->updated_at,
        ]);
    }
}
