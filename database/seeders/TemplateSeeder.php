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
            ['event_type' => 'task_assigned', 'channel' => 'email', 'subject' => 'New task assigned: {{task_title}}',
                'body' => "Hi,\n\nYou have been assigned to task \"{{task_title}}\" in project \"{{project_name}}\".\n\nDue: {{due_date}}"],

            // Mock CRM events
            ['event_type' => 'lead_assigned', 'channel' => 'in_app', 'subject' => null,
                'body' => 'A new lead, "{{lead_name}}", has been assigned to you.'],
            ['event_type' => 'lead_assigned', 'channel' => 'email', 'subject' => 'New lead assigned: {{lead_name}}',
                'body' => "Hi,\n\nA new lead, \"{{lead_name}}\" from {{company_name}}, has been assigned to you.\n\nContact: {{contact_email}}"],

            // Stretch mock events (HR / Finance), kept for extensibility demo
            ['event_type' => 'vacation_approved', 'channel' => 'in_app', 'subject' => null,
                'body' => 'Your vacation request from {{start_date}} to {{end_date}} was approved.'],
            ['event_type' => 'vacation_approved', 'channel' => 'email', 'subject' => 'Vacation request approved',
                'body' => "Hi,\n\nYour vacation request from {{start_date}} to {{end_date}} has been approved by {{approver_name}}."],

            ['event_type' => 'invoice_created', 'channel' => 'in_app', 'subject' => null,
                'body' => 'Invoice {{invoice_number}} for {{amount}} has been created.'],
            ['event_type' => 'invoice_created', 'channel' => 'email', 'subject' => 'Invoice {{invoice_number}} created',
                'body' => "Hi,\n\nInvoice {{invoice_number}} for {{amount}} has been created and is due {{due_date}}."],
        ];

        foreach ($templates as $template) {
            NotificationTemplate::updateOrCreate(
                ['event_type' => $template['event_type'], 'channel' => $template['channel']],
                ['subject' => $template['subject'], 'body' => $template['body']]
            );
        }

        $this->command?->info('Seeded notification templates for 4 event types x 2 channels.');
    }
}
