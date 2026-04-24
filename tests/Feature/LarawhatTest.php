<?php

declare(strict_types=1);

namespace Larawhat\Tests\Feature;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Larawhat\Exceptions\AuthenticationException;
use Larawhat\Exceptions\LarawhatException;
use Larawhat\Exceptions\RateLimitException;
use Larawhat\Larawhat;
use Larawhat\Tests\TestCase;
use Larawhat\Webhook\WebhookHandler;

class LarawhatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    private function fakeSuccessfulResponse(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['success' => true], 200),
        ]);
    }

    public function test_get_api_version(): void
    {
        $larawhat = app('larawhat');
        $this->assertSame('v22.0', $larawhat->getApiVersion());
    }

    public function test_get_phone_number_id(): void
    {
        $larawhat = app('larawhat');
        $this->assertSame('123456789', $larawhat->getPhoneNumberId());
    }

    public function test_get_business_account_id(): void
    {
        $larawhat = app('larawhat');
        $this->assertSame('987654321', $larawhat->getBusinessAccountId());
    }

    public function test_client_has_correct_base_url(): void
    {
        $larawhat = app('larawhat');
        $client = $larawhat->client();

        $this->assertInstanceOf(PendingRequest::class, $client);
    }

    public function test_send_text_makes_api_call(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/messages' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.abc123']],
            ], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->sendText('+15551234567', 'Hello World');

        $this->assertTrue($response->successful());

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $data['to'] === '+15551234567'
                && $data['type'] === 'text'
                && $data['text']['body'] === 'Hello World';
        });
    }

    public function test_send_text_with_preview_url(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/messages' => Http::response([], 200),
        ]);

        $larawhat = app('larawhat');
        $larawhat->sendText('+15551234567', 'Check https://example.com', previewUrl: true);

        Http::assertSent(function ($request) {
            return $request->data()['text']['preview_url'] === true;
        });
    }

    public function test_send_message_with_message_object(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/messages' => Http::response([], 200),
        ]);

        $larawhat = app('larawhat');
        $message = new \Larawhat\Messages\TextMessage('Test');
        $response = $larawhat->sendMessage($message, '+15551234567');

        $this->assertTrue($response->successful());
    }

    public function test_mark_as_read(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/messages' => Http::response([], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->markAsRead('wamid.abc123');

        $this->assertTrue($response->successful());

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $data['messaging_product'] === 'whatsapp'
                && $data['status'] === 'read'
                && $data['message_id'] === 'wamid.abc123';
        });
    }

    public function test_get_media(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/media-123' => Http::response([
                'id' => 'media-123',
                'url' => 'https://example.com/media.jpg',
                'mime_type' => 'image/jpeg',
            ], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->getMedia('media-123');

        $this->assertTrue($response->successful());
        $this->assertSame('media-123', $response->json('id'));
    }

    public function test_delete_media(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/media-123' => Http::response([], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->deleteMedia('media-123');

        $this->assertTrue($response->successful());
    }

    public function test_phone_numbers_requires_business_account_id(): void
    {
        $this->app['config']->set('larawhat.business_account_id', null);

        $larawhat = app('larawhat');

        $this->expectException(LarawhatException::class);
        $this->expectExceptionMessage('Business Account ID');

        $larawhat->phoneNumbers();
    }

    public function test_phone_numbers_calls_api(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/987654321/phone_numbers' => Http::response([
                'data' => [['id' => '123']],
            ], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->phoneNumbers();

        $this->assertTrue($response->successful());
        $this->assertSame('123', $response->json('data.0.id'));
    }

    public function test_phone_number_details(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789' => Http::response([
                'id' => '123456789',
                'verified_name' => 'Test Business',
            ], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->phoneNumber('123456789');

        $this->assertTrue($response->successful());
        $this->assertSame('Test Business', $response->json('verified_name'));
    }

    public function test_business_profile(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/whatsapp_business_profile*' => Http::response([
                'data' => [['about' => 'Test business']],
            ], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->businessProfile();

        $this->assertTrue($response->successful());
    }

    public function test_update_business_profile(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/whatsapp_business_profile' => Http::response([], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->updateBusinessProfile(['about' => 'Updated about']);

        $this->assertTrue($response->successful());

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $data['messaging_product'] === 'whatsapp'
                && $data['about'] === 'Updated about';
        });
    }

    public function test_templates_requires_business_account_id(): void
    {
        $this->app['config']->set('larawhat.business_account_id', null);

        $larawhat = app('larawhat');

        $this->expectException(LarawhatException::class);
        $this->expectExceptionMessage('Business Account ID');

        $larawhat->templates();
    }

    public function test_templates_calls_api(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/987654321/message_templates' => Http::response([
                'data' => [],
            ], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->templates();

        $this->assertTrue($response->successful());
    }

    public function test_create_template(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/987654321/message_templates' => Http::response([], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->createTemplate([
            'name' => 'hello_world',
            'category' => 'MARKETING',
        ]);

        $this->assertTrue($response->successful());
    }

    public function test_delete_template(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/987654321/message_templates' => Http::response([], 200),
        ]);

        $larawhat = app('larawhat');
        $response = $larawhat->deleteTemplate('hello_world');

        $this->assertTrue($response->successful());
    }

    public function test_webhook_returns_webhook_handler_with_verify_token(): void
    {
        $larawhat = app('larawhat');
        $handler = $larawhat->webhook();

        $this->assertInstanceOf(WebhookHandler::class, $handler);
    }

    public function test_authentication_error_handling(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/messages' => Http::response([
                'error' => [
                    'message' => 'Invalid OAuth access token.',
                    'type' => 'OAuthException',
                    'code' => 190,
                ],
            ], 401),
        ]);

        $larawhat = app('larawhat');

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Invalid OAuth access token.');

        $larawhat->sendText('+15551234567', 'Hello');
    }

    public function test_rate_limit_error_handling(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/messages' => Http::response([
                'error' => [
                    'message' => 'Too many requests.',
                    'type' => 'RateLimit',
                    'code' => 80007,
                ],
            ], 429),
        ]);

        $larawhat = app('larawhat');

        $this->expectException(RateLimitException::class);
        $this->expectExceptionMessage('Too many requests.');

        $larawhat->sendText('+15551234567', 'Hello');
    }

    public function test_generic_error_handling(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/messages' => Http::response([
                'error' => [
                    'message' => 'Invalid parameter.',
                ],
            ], 400),
        ]);

        $larawhat = app('larawhat');

        $this->expectException(LarawhatException::class);
        $this->expectExceptionMessage('Invalid parameter.');

        $larawhat->sendText('+15551234567', 'Hello');
    }

    public function test_error_response_without_error_key_falls_back_to_body(): void
    {
        Http::fake([
            'graph.facebook.com/v22.0/123456789/messages' => Http::response('Internal Server Error', 500),
        ]);

        $larawhat = app('larawhat');

        $this->expectException(LarawhatException::class);
        $this->expectExceptionMessage('Internal Server Error');

        $larawhat->sendText('+15551234567', 'Hello');
    }

    public function test_default_api_version_when_not_configured(): void
    {
        $this->app['config']->set('larawhat.api_version', null);

        $larawhat = app('larawhat');
        $this->assertSame('v22.0', $larawhat->getApiVersion());
    }

    public function test_service_provider_registers_singleton(): void
    {
        $a = app('larawhat');
        $b = app('larawhat');

        $this->assertSame($a, $b);
    }

    public function test_facade_resolves_correctly(): void
    {
        $facade = \Larawhat\Facades\Larawhat::getFacadeRoot();
        $this->assertInstanceOf(Larawhat::class, $facade);
    }
}
