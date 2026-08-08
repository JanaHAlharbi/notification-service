<?php

namespace App\Services\Providers;

use App\Models\Delivery;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Fake email "provider" for local development (R-5.2 / Out of Scope: no
 * real email gateway is ever used). It logs the rendered email instead of
 * sending it anywhere.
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

        Log::channel(config('logging.default'))->info('fake_email_sent', [
            'to' => $delivery->recipient,
            'subject' => $rendered['subject'],
            'body' => $rendered['body'],
        ]);
    }
}
