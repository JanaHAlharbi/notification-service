<?php

namespace App\Services;

use App\Exceptions\MissingTemplateException;
use App\Models\NotificationTemplate;

/**
 * Fills in {{placeholder}} tokens in a stored template using data from the
 * original event payload (R-6).
 */
class TemplateRenderer
{
    /**
     * @param  array<string, mixed>  $data
     * @return array{subject: ?string, body: string}
     */
    public function render(string $eventType, string $channel, array $data): array
    {
        $template = NotificationTemplate::where('event_type', $eventType)
            ->where('channel', $channel)
            ->first();

        if (! $template) {
            throw new MissingTemplateException(
                "No notification template is registered for event_type=\"{$eventType}\" channel=\"{$channel}\"."
            );
        }

        return [
            'subject' => $template->subject ? $this->fill($template->subject, $data) : null,
            'body' => $this->fill($template->body, $data),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fill(string $template, array $data): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/',
            function (array $matches) use ($data) {
                return (string) (data_get($data, $matches[1]) ?? '');
            },
            $template
        );
    }
}
