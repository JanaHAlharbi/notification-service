<?php

namespace App\Services\Providers;

use App\Models\Delivery;

/**
 * Every notification channel (in_app, email, sms, push, ...) implements
 * this interface. Adding a new channel means writing one new class and
 * registering it in config/notifications.php - no changes to the fanout,
 * job, or retry logic (R-5 extensibility requirement).
 */
interface ProviderInterface
{
    /**
     * Attempt to deliver the notification. Should throw an exception on
     * any failure so the caller (SendDeliveryJob) can record it and let
     * the queue's retry mechanism take over.
     *
     * @param  array{subject: ?string, body: string}  $rendered
     */
    public function send(Delivery $delivery, array $rendered): void;
}
