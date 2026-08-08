<?php

namespace Tests\Unit;

use App\Exceptions\MissingTemplateException;
use App\Models\NotificationTemplate;
use App\Services\TemplateRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateRendererTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fills_placeholders_from_event_data(): void
    {
        NotificationTemplate::create([
            'event_type' => 'task_assigned',
            'channel' => 'email',
            'subject' => 'Task: {{task_title}}',
            'body' => 'Hi {{recipient_name}}, you got "{{task_title}}".',
        ]);

        $rendered = (new TemplateRenderer)->render('task_assigned', 'email', [
            'task_title' => 'Write the README',
            'recipient_name' => 'Alice',
        ]);

        $this->assertSame('Task: Write the README', $rendered['subject']);
        $this->assertSame('Hi Alice, you got "Write the README".', $rendered['body']);
    }

    public function test_missing_data_keys_render_as_empty_string_not_an_error(): void
    {
        NotificationTemplate::create([
            'event_type' => 'task_assigned',
            'channel' => 'in_app',
            'body' => 'Hello {{recipient_name}}!',
        ]);

        $rendered = (new TemplateRenderer)->render('task_assigned', 'in_app', []);

        $this->assertSame('Hello !', $rendered['body']);
    }

    public function test_missing_template_throws_a_clear_exception(): void
    {
        $this->expectException(MissingTemplateException::class);

        (new TemplateRenderer)->render('unknown_event', 'in_app', []);
    }
}
