<?php

declare(strict_types=1);

namespace Larawhat\Tests\Unit\Messages;

use Larawhat\Messages\TemplateMessage;
use PHPUnit\Framework\TestCase;

class TemplateMessageTest extends TestCase
{
    public function test_basic_template_payload(): void
    {
        $message = new TemplateMessage('hello_world');
        $payload = $message->toPayload('+1234567890');

        $this->assertSame('whatsapp', $payload['messaging_product']);
        $this->assertSame('individual', $payload['recipient_type']);
        $this->assertSame('+1234567890', $payload['to']);
        $this->assertSame('template', $payload['type']);
        $this->assertSame('hello_world', $payload['template']['name']);
        $this->assertSame('en_US', $payload['template']['language']['code']);
        $this->assertSame('deterministic', $payload['template']['language']['policy']);
        $this->assertArrayNotHasKey('components', $payload['template']);
    }

    public function test_custom_language(): void
    {
        $message = new TemplateMessage('hello', 'fr_FR', TemplateMessage::LANGUAGE_POLICY_FALLBACK);
        $payload = $message->toPayload('+1');

        $this->assertSame('fr_FR', $payload['template']['language']['code']);
        $this->assertSame('fallback', $payload['template']['language']['policy']);
    }

    public function test_body_parameters(): void
    {
        $message = new TemplateMessage('hello');
        $message->addBodyParameter('John');
        $message->addBodyParameter('Doe');

        $payload = $message->toPayload('+1');

        $this->assertCount(1, $payload['template']['components']);
        $component = $payload['template']['components'][0];
        $this->assertSame('body', $component['type']);
        $this->assertCount(2, $component['parameters']);
        $this->assertSame(['type' => 'text', 'text' => 'John'], $component['parameters'][0]);
        $this->assertSame(['type' => 'text', 'text' => 'Doe'], $component['parameters'][1]);
    }

    public function test_header_text_parameter(): void
    {
        $message = new TemplateMessage('hello');
        $message->addHeaderText('Welcome!');

        $payload = $message->toPayload('+1');

        $component = $payload['template']['components'][0];
        $this->assertSame('header', $component['type']);
        $this->assertSame(['type' => 'text', 'text' => 'Welcome!'], $component['parameters'][0]);
    }

    public function test_header_media_parameter(): void
    {
        $message = new TemplateMessage('hello');
        $message->addHeaderMedia('https://example.com/img.jpg');

        $payload = $message->toPayload('+1');

        $component = $payload['template']['components'][0];
        $this->assertSame('header', $component['type']);
        $this->assertSame('image', $component['parameters'][0]['type']);
        $this->assertSame('https://example.com/img.jpg', $component['parameters'][0]['image']['link']);
    }

    public function test_button_parameter(): void
    {
        $message = new TemplateMessage('hello');
        $message->addButtonParameter('url', 'https://example.com');

        $payload = $message->toPayload('+1');

        $component = $payload['template']['components'][0];
        $this->assertSame('button', $component['type']);
        $this->assertSame('url', $component['parameters'][0]['type']);
        $this->assertSame('https://example.com', $component['parameters'][0]['url']['text']);
    }

    public function test_all_components_together(): void
    {
        $message = new TemplateMessage('full_template');
        $message->addHeaderText('Header');
        $message->addBodyParameter('World');
        $message->addButtonParameter('url', 'https://example.com');

        $payload = $message->toPayload('+1');

        $this->assertCount(3, $payload['template']['components']);
        $this->assertSame('header', $payload['template']['components'][0]['type']);
        $this->assertSame('body', $payload['template']['components'][1]['type']);
        $this->assertSame('button', $payload['template']['components'][2]['type']);
    }

    public function test_fluent_setters_return_self(): void
    {
        $message = new TemplateMessage('hello');

        $this->assertSame($message, $message->name('world'));
        $this->assertSame($message, $message->language('es_ES'));
        $this->assertSame($message, $message->addBodyParameter('p1'));
        $this->assertSame($message, $message->addHeaderText('h1'));
        $this->assertSame($message, $message->addHeaderMedia('link'));
        $this->assertSame($message, $message->addButtonParameter('quick_reply', 'click'));
    }

    public function test_language_setter_updates_both_code_and_policy(): void
    {
        $message = new TemplateMessage('hello');
        $message->language('es_MX', TemplateMessage::LANGUAGE_POLICY_FALLBACK);

        $payload = $message->toPayload('+1');
        $this->assertSame('es_MX', $payload['template']['language']['code']);
        $this->assertSame('fallback', $payload['template']['language']['policy']);
    }
}
