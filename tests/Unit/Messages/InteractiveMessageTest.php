<?php

declare(strict_types=1);

namespace Larawhat\Tests\Unit\Messages;

use Larawhat\Exceptions\InvalidArgumentException;
use Larawhat\Messages\InteractiveMessage;
use PHPUnit\Framework\TestCase;

class InteractiveMessageTest extends TestCase
{
    public function test_valid_types_are_accepted(): void
    {
        $validTypes = ['button', 'list', 'flow', 'catalog', 'product', 'product_list'];

        foreach ($validTypes as $type) {
            $message = new InteractiveMessage($type);
            $payload = $message->toPayload('+1');
            $this->assertSame($type, $payload['interactive']['type']);
        }
    }

    public function test_invalid_type_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid interactive type [invalid].');

        new InteractiveMessage('invalid');
    }

    public function test_buttons_factory_creates_button_message(): void
    {
        $message = InteractiveMessage::buttons(
            'Choose an option',
            [
                ['id' => 'btn1', 'title' => 'Option 1'],
                ['id' => 'btn2', 'title' => 'Option 2'],
            ],
            'Header text',
            'Footer text',
        );

        $payload = $message->toPayload('+1234567890');

        $this->assertSame('whatsapp', $payload['messaging_product']);
        $this->assertSame('individual', $payload['recipient_type']);
        $this->assertSame('+1234567890', $payload['to']);
        $this->assertSame('interactive', $payload['type']);
        $this->assertSame('button', $payload['interactive']['type']);

        $this->assertSame('Choose an option', $payload['interactive']['body']['text']);
        $this->assertSame('Header text', $payload['interactive']['header']['text']);
        $this->assertSame('Footer text', $payload['interactive']['footer']['text']);

        $this->assertCount(2, $payload['interactive']['action']['buttons']);
        $this->assertSame('reply', $payload['interactive']['action']['buttons'][0]['type']);
        $this->assertSame('btn1', $payload['interactive']['action']['buttons'][0]['reply']['id']);
        $this->assertSame('Option 1', $payload['interactive']['action']['buttons'][0]['reply']['title']);
    }

    public function test_buttons_without_header_and_footer(): void
    {
        $message = InteractiveMessage::buttons('Body', [['id' => 'btn1', 'title' => 'Click']]);
        $payload = $message->toPayload('+1');

        $this->assertArrayNotHasKey('header', $payload['interactive']);
        $this->assertArrayNotHasKey('footer', $payload['interactive']);
        $this->assertSame('Body', $payload['interactive']['body']['text']);
    }

    public function test_list_factory_creates_list_message(): void
    {
        $message = InteractiveMessage::list(
            'Select a product',
            'View Products',
            [
                [
                    'title' => 'Category A',
                    'rows' => [
                        ['id' => 'p1', 'title' => 'Product 1', 'description' => 'Desc 1'],
                        ['id' => 'p2', 'title' => 'Product 2'],
                    ],
                ],
            ],
            'Available Products',
            'Pick one',
        );

        $payload = $message->toPayload('+1');

        $this->assertSame('list', $payload['interactive']['type']);
        $this->assertSame('Select a product', $payload['interactive']['body']['text']);
        $this->assertSame('Available Products', $payload['interactive']['header']['text']);
        $this->assertSame('View Products', $payload['interactive']['action']['button']);
        $this->assertSame('Pick one', $payload['interactive']['footer']['text']);

        $this->assertCount(1, $payload['interactive']['action']['sections']);
        $this->assertCount(2, $payload['interactive']['action']['sections'][0]['rows']);
    }

    public function test_header_setter_for_text(): void
    {
        $message = new InteractiveMessage('button');
        $message->header('text', 'My header');

        $payload = $message->toPayload('+1');
        $this->assertSame(['type' => 'text', 'text' => 'My header'], $payload['interactive']['header']);
    }

    public function test_header_setter_for_media(): void
    {
        $message = new InteractiveMessage('button');
        $message->header('image', 'https://example.com/img.jpg');

        $payload = $message->toPayload('+1');
        $this->assertSame('image', $payload['interactive']['header']['type']);
        $this->assertSame('https://example.com/img.jpg', $payload['interactive']['header']['image']['link']);
    }

    public function test_body_and_footer_fluent_setters(): void
    {
        $message = new InteractiveMessage('button');
        $message->body('Hello body');
        $message->footer('Hello footer');

        $payload = $message->toPayload('+1');

        $this->assertSame('Hello body', $payload['interactive']['body']['text']);
        $this->assertSame('Hello footer', $payload['interactive']['footer']['text']);
    }

    public function test_fluent_setters_return_self(): void
    {
        $message = new InteractiveMessage('button');

        $this->assertSame($message, $message->body('text'));
        $this->assertSame($message, $message->footer('text'));
        $this->assertSame($message, $message->header('text', 'content'));
    }
}
