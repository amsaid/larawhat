<?php

declare(strict_types=1);

namespace Larawhat\Tests\Unit\Webhook;

use Illuminate\Http\Request;
use Larawhat\Exceptions\WebhookVerificationException;
use Larawhat\Webhook\WebhookHandler;
use PHPUnit\Framework\TestCase;

class WebhookHandlerTest extends TestCase
{
    public function test_verify_successful(): void
    {
        $handler = new WebhookHandler('my-secret-token');
        $request = Request::create('/', 'GET', [
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'my-secret-token',
            'hub_challenge' => 'challenge-abc',
        ]);

        $response = $handler->verify($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('challenge-abc', $response->getContent());
        $this->assertSame('text/plain', $response->headers->get('Content-Type'));
    }

    public function test_verify_fails_on_token_mismatch(): void
    {
        $handler = new WebhookHandler('my-secret-token');
        $request = Request::create('/', 'GET', [
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'wrong-token',
            'hub_challenge' => 'challenge-abc',
        ]);

        $this->expectException(WebhookVerificationException::class);
        $this->expectExceptionMessage('Webhook verification failed');

        $handler->verify($request);
    }

    public function test_verify_fails_on_wrong_mode(): void
    {
        $handler = new WebhookHandler('my-secret-token');
        $request = Request::create('/', 'GET', [
            'hub_mode' => 'invalid_mode',
            'hub_verify_token' => 'my-secret-token',
            'hub_challenge' => 'challenge-abc',
        ]);

        $this->expectException(WebhookVerificationException::class);
        $handler->verify($request);
    }

    public function test_verify_fails_on_missing_challenge(): void
    {
        $handler = new WebhookHandler('my-secret-token');
        $request = Request::create('/', 'GET', [
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'my-secret-token',
        ]);

        $this->expectException(WebhookVerificationException::class);
        $handler->verify($request);
    }

    public function test_handle_valid_message_payload(): void
    {
        $handler = new WebhookHandler('secret');
        $request = Request::create('/', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'id' => '123',
                    'changes' => [
                        [
                            'field' => 'messages',
                            'value' => [
                                'messaging_product' => 'whatsapp',
                                'metadata' => [
                                    'phone_number_id' => '987654321',
                                ],
                                'messages' => [
                                    [
                                        'from' => '+123',
                                        'id' => 'wamid.1',
                                        'type' => 'text',
                                        'text' => ['body' => 'Hi'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]));

        $result = $handler->handle($request);

        $this->assertSame(['status' => 'handled'], $result);
    }

    public function test_handle_invalid_payload_returns_ignored(): void
    {
        $handler = new WebhookHandler('secret');
        $request = Request::create('/', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'object' => 'invalid',
        ]));

        $result = $handler->handle($request);

        $this->assertSame(['status' => 'ignored', 'reason' => 'invalid payload'], $result);
    }

    public function test_on_message_callback_is_called(): void
    {
        $handler = new WebhookHandler('secret');
        $called = false;

        $handler->onMessage(function ($webhookRequest) use (&$called) {
            $called = true;
            $this->assertSame('Hi', $webhookRequest->textBody());
        });

        $request = Request::create('/', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '123',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => ['phone_number_id' => '987654321'],
                        'messages' => [[
                            'from' => '+123',
                            'id' => 'wamid.1',
                            'type' => 'text',
                            'text' => ['body' => 'Hi'],
                        ]],
                    ],
                ]],
            ]],
        ]));

        $handler->handle($request);

        $this->assertTrue($called);
    }

    public function test_on_status_callback_is_called(): void
    {
        $handler = new WebhookHandler('secret');
        $called = false;

        $handler->onStatus(function ($webhookRequest) use (&$called) {
            $called = true;
            $this->assertSame('delivered', $webhookRequest->statuses()[0]['status']);
        });

        $request = Request::create('/', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '123',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => ['phone_number_id' => '987654321'],
                        'statuses' => [[
                            'id' => 'status-1',
                            'status' => 'delivered',
                        ]],
                    ],
                ]],
            ]],
        ]));

        $handler->handle($request);

        $this->assertTrue($called);
    }

    public function test_on_any_callback_is_called_for_all_events(): void
    {
        $handler = new WebhookHandler('secret');
        $callCount = 0;

        $handler->onAny(function () use (&$callCount) {
            $callCount++;
        });

        $request = Request::create('/', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '123',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => ['phone_number_id' => '987654321'],
                        'messages' => [[
                            'from' => '+123',
                            'id' => 'wamid.1',
                            'type' => 'text',
                            'text' => ['body' => 'Hi'],
                        ]],
                        'statuses' => [[
                            'id' => 'status-1',
                            'status' => 'delivered',
                        ]],
                    ],
                ]],
            ]],
        ]));

        $handler->onMessage(function () {});
        $handler->onStatus(function () {});

        $handler->handle($request);

        $this->assertSame(1, $callCount);
    }

    public function test_on_any_callback_receives_webhook_request(): void
    {
        $handler = new WebhookHandler('secret');
        $receivedFrom = null;

        $handler->onAny(function ($webhookRequest) use (&$receivedFrom) {
            $receivedFrom = $webhookRequest->from();
        });

        $request = Request::create('/', 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '123',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => ['phone_number_id' => '987654321'],
                        'messages' => [[
                            'from' => '+15551234567',
                            'id' => 'wamid.1',
                            'type' => 'text',
                            'text' => ['body' => 'Hello'],
                        ]],
                    ],
                ]],
            ]],
        ]));

        $handler->handle($request);

        $this->assertSame('+15551234567', $receivedFrom);
    }

    public function test_fluent_callbacks_return_self(): void
    {
        $handler = new WebhookHandler('secret');

        $this->assertSame($handler, $handler->onMessage(fn () => null));
        $this->assertSame($handler, $handler->onStatus(fn () => null));
        $this->assertSame($handler, $handler->onAny(fn () => null));
    }
}
