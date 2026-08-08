<?php

namespace Tests;

use App\Models\SourceSystem;

trait CreatesSourceSystems
{
    protected function createActiveSourceSystem(string $plaintextKey = 'test-key-123', bool $active = true): SourceSystem
    {
        return SourceSystem::create([
            'name' => 'Test Source System',
            'slug' => 'test-source-'.uniqid(),
            'api_key_hash' => SourceSystem::hashKey($plaintextKey),
            'active' => $active,
        ]);
    }

    protected function seedTaskAssignedTemplates(): void
    {
        \App\Models\NotificationTemplate::create([
            'event_type' => 'task_assigned',
            'channel' => 'in_app',
            'body' => 'You have been assigned to task "{{task_title}}".',
        ]);

        \App\Models\NotificationTemplate::create([
            'event_type' => 'task_assigned',
            'channel' => 'email',
            'subject' => '{{task_title}} just landed in your queue',
            'body' => "Heads up — \"{{task_title}}\" just got added to your plate on {{project_name}}. It's due {{due_date}}, so plan accordingly.",
        ]);
    }
}
