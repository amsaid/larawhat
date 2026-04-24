<?php

declare(strict_types=1);

namespace Larawhat\Tests\Unit\Messages;

use Larawhat\Messages\TextMessage;
use PHPUnit\Framework\TestCase;

class TextMessageTest extends TestCase
{
    public function test_to_payload_includes_all_required_fields(): void
    {
        $message = new TextMessage('Hello World');
        $payload = $message->toPayload('+1234567890');

        $this->assertSame('whatsapp', $payload['messaging_product']);
        $this->assertSame('individual', $payload['recipient_type']);
        $this->assertSame('+1234567890', $payload['to']);
        $this->assertSame('text', $payload['type']);
        $this->assertSame('Hello World', $payload['text']['body']);
    }

    public function test_preview_url_defaults_to_false(): void
    {
        $message = new TextMessage('Hello');
        $payload = $message->toPayload('+1234567890');

        $this->assertFalse($payload['text']['preview_url']);
    }

    public function test_preview_url_can_be_enabled_via_constructor(): void
    {
        $message = new TextMessage('Hello', previewUrl: true);
        $payload = $message->toPayload('+1234567890');

        $this->assertTrue($payload['text']['preview_url']);
    }

    public function test_body_can_be_updated_fluently(): void
    {
        $message = new TextMessage('Original');
        $result = $message->body('Updated');

        $this->assertSame($message, $result);
        $this->assertSame('Updated', $message->toPayload('+1')['text']['body']);
    }

    public function test_preview_url_can_be_toggled_fluently(): void
    {
        $message = new TextMessage('Hello');
        $message->previewUrl(true);

        $this->assertTrue($message->toPayload('+1')['text']['preview_url']);

        $message->previewUrl(false);

        $this->assertFalse($message->toPayload('+1')['text']['preview_url']);
    }

    public function test_to_payload_has_correct_structure(): void
    {
        $message = new TextMessage('Test body', true);
        $payload = $message->toPayload('+44');

        $this->assertCount(5, $payload);
        $this->assertArrayHasKey('messaging_product', $payload);
        $this->assertArrayHasKey('recipient_type', $payload);
        $this->assertArrayHasKey('to', $payload);
        $this->assertArrayHasKey('type', $payload);
        $this->assertArrayHasKey('text', $payload);
    }
}
