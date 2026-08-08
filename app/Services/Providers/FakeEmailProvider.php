<?php

namespace App\Services\Providers;

use App\Mail\DeliveryNotificationMail;
use App\Models\Delivery;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Email provider for local development. Sends through Mailtrap's SMTP
 * sandbox (see `.env` MAIL_* / config/mail.php) - messages land in a
 * Mailtrap inbox, never a real recipient, so it's safe to leave wired up
 * outside of production.
 *
 * To make failure/retry behaviour demoable, the event payload can include
 * `simulate_failure: true` and, optionally, `simulate_failure_recipients`
 * (a list of recipients to fail; defaults to all recipients on this
 * channel). This lets the demo trigger a fake provider outage on command.
 */
class FakeEmailProvider implements ProviderInterface
{
    public function send(Delivery $delivery, array $rendered): void
    {
        $payload = $delivery->event->payload ?? [];

        if (! empty($payload['simulate_failure'])) {
            $targets = $payload['simulate_failure_recipients'] ?? null;

            if ($targets === null || in_array($delivery->recipient, $targets, true)) {
                throw new RuntimeException('Simulated email provider outage (simulate_failure=true).');
            }
        }

        Mail::to($delivery->recipient)->send(new DeliveryNotificationMail($rendered, $delivery->event->event_type));
    }
}
