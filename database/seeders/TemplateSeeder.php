<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;

/**
 * R-6: English MVP templates for every mock event type x channel pair
 * used in the demo.
 */
class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            // Mock PM system events
            ['event_type' => 'task_assigned', 'channel' => 'in_app', 'subject' => null,
                'body' => 'You have been assigned to task "{{task_title}}".'],
            ['event_type' => 'task_assigned', 'channel' => 'email', 'subject' => '{{task_title}} just landed in your queue',
                'body' => "Heads up — \"{{task_title}}\" just got added to your plate on {{project_name}}. It's due {{due_date}}, so plan accordingly."],

            ['event_type' => 'comment_added', 'channel' => 'in_app', 'subject' => null,
                'body' => 'New comment from {{comment_author}} on task "{{task_title}}".'],
            ['event_type' => 'comment_added', 'channel' => 'email', 'subject' => '{{comment_author}} commented on {{task_title}}',
                'body' => "{{comment_author}} just left a comment on \"{{task_title}}\":\n\n\"{{comment_text}}\"\n\nWorth a quick reply when you get a chance."],

            ['event_type' => 'sprint_started', 'channel' => 'in_app', 'subject' => null,
                'body' => 'Sprint "{{sprint_name}}" has started.'],
            ['event_type' => 'sprint_started', 'channel' => 'email', 'subject' => '{{sprint_name}} is officially underway',
                'body' => "{{sprint_name}} is now underway, running from {{start_date}} to {{end_date}}. Let's make it a good one."],

            // Mock CRM events
            ['event_type' => 'deal_lost', 'channel' => 'in_app', 'subject' => null,
                'body' => 'Deal "{{deal_name}}" with {{company_name}} was lost.'],
            ['event_type' => 'deal_lost', 'channel' => 'email', 'subject' => "{{deal_name}} didn't come through",
                'body' => "Wanted to flag that the {{deal_name}} deal with {{company_name}} fell through. The reason given: {{lost_reason}}."],

            ['event_type' => 'deal_won', 'channel' => 'in_app', 'subject' => null,
                'body' => 'Deal "{{deal_name}}" with {{company_name}} was won!'],
            ['event_type' => 'deal_won', 'channel' => 'email', 'subject' => '{{deal_name}} is officially closed',
                'body' => 'Good news — {{company_name}} just signed on for {{deal_name}}, worth {{deal_value}}. Nice work closing this one.'],
        ];

        foreach ($templates as $template) {
            NotificationTemplate::updateOrCreate(
                ['event_type' => $template['event_type'], 'channel' => $template['channel']],
                ['subject' => $template['subject'], 'body' => $template['body']]
            );
        }

        $this->command?->info('Seeded notification templates for 5 event types x 2 channels.');
    }
}
