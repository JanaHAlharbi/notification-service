<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The email sent for a single delivery. Wraps the already-rendered
 * subject/body produced by the templating layer in a branded HTML shell -
 * a header bar, an event-type color accent + badge, and a muted footer.
 * Everything is inline-styled with literal hex colors and a <table> for
 * the header logo+text row, since that's what actually survives across
 * email clients (Outlook strips <style> blocks and doesn't do flexbox).
 */
class DeliveryNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Per-event-type accent colors: the left stripe on the body section,
     * and the badge pill's background/text. Anything not listed here
     * (including entirely unknown event types) falls back to the neutral
     * gray triple below - never throws.
     */
    private const COLORS = [
        // PM system events (task_assigned, comment_added, sprint_started)
        'task_assigned' => ['stripe' => '#7F77DD', 'badge_bg' => '#EEEDFE', 'badge_text' => '#3C3489'],
        'comment_added' => ['stripe' => '#7F77DD', 'badge_bg' => '#EEEDFE', 'badge_text' => '#3C3489'],
        'sprint_started' => ['stripe' => '#7F77DD', 'badge_bg' => '#EEEDFE', 'badge_text' => '#3C3489'],

        // CRM events (deal_lost, deal_won)
        'deal_lost' => ['stripe' => '#1D9E75', 'badge_bg' => '#E1F5EE', 'badge_text' => '#085041'],
        'deal_won' => ['stripe' => '#1D9E75', 'badge_bg' => '#E1F5EE', 'badge_text' => '#085041'],
    ];

    private const FALLBACK_COLORS = ['stripe' => '#888780', 'badge_bg' => '#F1EFE8', 'badge_text' => '#444441'];

    /**
     * @param  array{subject: ?string, body: string}  $rendered
     */
    public function __construct(public array $rendered, public string $eventType)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->rendered['subject'] ?? '',
        );
    }

    public function content(): Content
    {
        $colors = self::COLORS[$this->eventType] ?? self::FALLBACK_COLORS;
        $badgeLabel = ucfirst(str_replace('_', ' ', $this->eventType));
        $bodyHtml = nl2br(e($this->rendered['body']));

        $html = <<<HTML
        <div style="background-color:#f4f4f5;padding:24px;font-family:Arial, Helvetica, sans-serif;">
          <div style="max-width:520px;margin:0 auto;background-color:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #e4e4e7;">

            <div style="background-color:#534AB7;padding:16px 20px;">
              <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td style="width:32px;height:32px;border-radius:50%;background-color:#ffffff;text-align:center;vertical-align:middle;font-size:14px;font-weight:500;color:#3C3489;">N</td>
                  <td style="padding-left:10px;font-size:15px;font-weight:500;color:#ffffff;vertical-align:middle;">Notification service</td>
                </tr>
              </table>
            </div>

            <div style="border-left:4px solid {$colors['stripe']};padding:24px;">
              <span style="display:inline-block;background-color:{$colors['badge_bg']};color:{$colors['badge_text']};font-size:11px;font-weight:500;padding:3px 10px;border-radius:20px;">{$badgeLabel}</span>
              <div style="margin-top:16px;font-size:14px;line-height:1.7;color:#2c2c2a;">{$bodyHtml}</div>
            </div>

            <div style="border-top:1px solid #e4e4e7;padding:16px 24px;font-size:12px;color:#888780;">
              This is an automated test notification &mdash; sent via Mailtrap sandbox, not a real inbox.
            </div>

          </div>
        </div>
        HTML;

        return new Content(
            htmlString: $html,
        );
    }
}
