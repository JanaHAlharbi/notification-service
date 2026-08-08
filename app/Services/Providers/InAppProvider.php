<?php

namespace App\Services\Providers;

use App\Models\Delivery;
use App\Models\InAppNotification;

/**
 * "Delivering" an in-app notification just means persisting it so it shows
 * up when the recipient lists their notifications via the API (R-5.1).
 */
class InAppProvider implements ProviderInterface
{
    public function send(Delivery $delivery, array $rendered): void
    {
        InAppNotification::create([
            'delivery_id' => $delivery->id,
            'recipient' => $delivery->recipient,
            'title' => $rendered['subject'],
            'body' => $rendered['body'],
        ]);
    }
}
