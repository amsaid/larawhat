<?php

declare(strict_types=1);

namespace Larawhat\Tests\Unit\Webhook;

use Larawhat\Webhook\WebhookRequest;
use PHPUnit\Framework\TestCase;

class WebhookRequestTest extends TestCase
{
    private function validPayload(): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'id' => '123456',
                    'changes' => [
                        [
                            'field' => 'messages',
                            'value' => [
                                'messaging_product' => 'whatsapp',
                                'metadata' => [
                                    'display_phone_number' => '+15551234567',
                                    'phone_number_id' => '123456789',
                                ],
                                'messages' => [
                                    [
                                        'from' => '+15559876543',
                                        'id' => 'wamid.abc123',
                                        'timestamp' => '1234567890',
                                        'type' => 'text',
                                        'text' => [
                                            'body' => 'Hello world',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function test_is_valid_with_valid_payload(): void
    {
        $request = new WebhookRequest($this->validPayload());
        $this->assertTrue($request->isValid());
    }

    public function test_is_valid_with_invalid_payload(): void
    {
        $request = new WebhookRequest(['foo' => 'bar']);
        $this->assertFalse($request->isValid());
    }

    public function test_is_valid_with_empty_payload(): void
    {
        $request = new WebhookRequest([]);
        $this->assertFalse($request->isValid());
    }

    public function test_payload_returns_raw_payload(): void
    {
        $data = $this->validPayload();
        $request = new WebhookRequest($data);

        $this->assertSame($data, $request->payload());
    }

    public function test_entry_returns_first_entry(): void
    {
        $request = new WebhookRequest($this->validPayload());

        $this->assertIsArray($request->entry());
        $this->assertSame('123456', $request->entry()['id']);
    }

    public function test_entry_returns_null_for_missing_entry(): void
    {
        $request = new WebhookRequest([]);
        $this->assertNull($request->entry());
    }

    public function test_value_returns_changes_value(): void
    {
        $request = new WebhookRequest($this->validPayload());

        $value = $request->value();
        $this->assertIsArray($value);
        $this->assertSame('whatsapp', $value['messaging_product']);
    }

    public function test_value_returns_null_for_missing_value(): void
    {
        $request = new WebhookRequest([]);
        $this->assertNull($request->value());
    }

    public function test_field_returns_field_name(): void
    {
        $request = new WebhookRequest($this->validPayload());
        $this->assertSame('messages', $request->field());
    }

    public function test_metadata_returns_metadata(): void
    {
        $request = new WebhookRequest($this->validPayload());

        $metadata = $request->metadata();
        $this->assertIsArray($metadata);
        $this->assertSame('123456789', $metadata['phone_number_id']);
        $this->assertSame('+15551234567', $metadata['display_phone_number']);
    }

    public function test_phone_number_id_returns_correct_value(): void
    {
        $request = new WebhookRequest($this->validPayload());
        $this->assertSame('123456789', $request->phoneNumberId());
    }

    public function test_messages_returns_messages_array(): void
    {
        $request = new WebhookRequest($this->validPayload());

        $messages = $request->messages();
        $this->assertCount(1, $messages);
        $this->assertSame('Hello world', $messages[0]['text']['body']);
    }

    public function test_messages_returns_empty_array_when_missing(): void
    {
        $request = new WebhookRequest($this->validPayload());
        $this->assertSame([], $request->statuses());
    }

    public function test_statuses_returns_status_array(): void
    {
        $payload = $this->validPayload();
        $payload['entry'][0]['changes'][0]['value']['statuses'] = [
            ['id' => 'status-1', 'status' => 'delivered'],
        ];
        unset($payload['entry'][0]['changes'][0]['value']['messages']);

        $request = new WebhookRequest($payload);

        $statuses = $request->statuses();
        $this->assertCount(1, $statuses);
        $this->assertSame('delivered', $statuses[0]['status']);
    }

    public function test_message_returns_first_message(): void
    {
        $request = new WebhookRequest($this->validPayload());

        $msg = $request->message();
        $this->assertIsArray($msg);
        $this->assertSame('text', $msg['type']);
    }

    public function test_message_returns_null_when_no_messages(): void
    {
        $request = new WebhookRequest([]);
        $this->assertNull($request->message());
    }

    public function test_from_returns_sender_phone_number(): void
    {
        $request = new WebhookRequest($this->validPayload());
        $this->assertSame('+15559876543', $request->from());
    }

    public function test_message_type_returns_message_type(): void
    {
        $request = new WebhookRequest($this->validPayload());
        $this->assertSame('text', $request->messageType());
    }

    public function test_text_body_returns_text_content(): void
    {
        $request = new WebhookRequest($this->validPayload());
        $this->assertSame('Hello world', $request->textBody());
    }

    public function test_interactive_reply_returns_button_reply(): void
    {
        $payload = $this->validPayload();
        $payload['entry'][0]['changes'][0]['value']['messages'][0] = [
            'from' => '+15559876543',
            'id' => 'wamid.xyz',
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button_reply',
                'button_reply' => [
                    'id' => 'btn1',
                    'title' => 'Yes',
                ],
            ],
        ];

        $request = new WebhookRequest($payload);

        $reply = $request->interactiveReply();
        $this->assertSame('btn1', $reply['id']);
        $this->assertSame('Yes', $reply['title']);
    }

    public function test_interactive_reply_returns_list_reply(): void
    {
        $payload = $this->validPayload();
        $payload['entry'][0]['changes'][0]['value']['messages'][0] = [
            'from' => '+15559876543',
            'id' => 'wamid.xyz',
            'type' => 'interactive',
            'interactive' => [
                'type' => 'list_reply',
                'list_reply' => [
                    'id' => 'item1',
                    'title' => 'Product A',
                ],
            ],
        ];

        $request = new WebhookRequest($payload);
        $reply = $request->interactiveReply();

        $this->assertSame('item1', $reply['id']);
        $this->assertSame('Product A', $reply['title']);
    }

    public function test_interactive_reply_returns_null_for_non_interactive(): void
    {
        $request = new WebhookRequest($this->validPayload());
        $this->assertNull($request->interactiveReply());
    }

    public function test_profile_changes_filters_out_messages_and_statuses(): void
    {
        $payload = $this->validPayload();
        $payload['entry'][0]['changes'][0]['value']['profile_name'] = 'Updated Name';

        $request = new WebhookRequest($payload);

        $changes = $request->profileChanges();
        $this->assertIsArray($changes);
        $this->assertArrayHasKey('profile_name', $changes);
        $this->assertArrayNotHasKey('messages', $changes);
        $this->assertArrayNotHasKey('metadata', $changes);
        $this->assertSame('Updated Name', $changes['profile_name']);
    }

    public function test_profile_changes_returns_null_when_no_changes(): void
    {
        $request = new WebhookRequest($this->validPayload());
        $this->assertNull($request->profileChanges());
    }

    public function test_profile_changes_returns_null_when_value_is_null(): void
    {
        $request = new WebhookRequest([]);
        $this->assertNull($request->profileChanges());
    }
}
