<?php

declare(strict_types=1);

namespace Larawhat\Tests\Unit\Messages;

use Larawhat\Exceptions\InvalidArgumentException;
use Larawhat\Messages\MediaMessage;
use PHPUnit\Framework\TestCase;

class MediaMessageTest extends TestCase
{
    public function test_valid_types_are_accepted(): void
    {
        $validTypes = ['image', 'audio', 'video', 'document', 'sticker'];

        foreach ($validTypes as $type) {
            $message = new MediaMessage($type);
            $payload = $message->toPayload('+1');
            $this->assertSame($type, $payload['type']);
        }
    }

    public function test_invalid_type_throws_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid media type [invalid].');

        new MediaMessage('invalid');
    }

    public function test_invalid_type_via_flent_setter_throws_exception(): void
    {
        $message = new MediaMessage('image');

        $this->expectException(InvalidArgumentException::class);
        $message->type('invalid');
    }

    public function test_from_id_creates_message_with_media_id(): void
    {
        $message = MediaMessage::fromId('media-123', 'image', 'My caption');
        $payload = $message->toPayload('+1');

        $this->assertSame('image', $payload['type']);
        $this->assertSame('media-123', $payload['image']['id']);
        $this->assertSame('My caption', $payload['image']['caption']);
    }

    public function test_from_url_creates_message_with_link(): void
    {
        $message = MediaMessage::fromUrl('https://example.com/img.jpg', 'image', 'Caption');
        $payload = $message->toPayload('+1');

        $this->assertSame('image', $payload['type']);
        $this->assertSame('https://example.com/img.jpg', $payload['image']['link']);
        $this->assertSame('Caption', $payload['image']['caption']);
    }

    public function test_caption_not_included_for_audio_and_sticker(): void
    {
        $audio = MediaMessage::fromId('media-1', 'audio', 'Caption');
        $this->assertArrayNotHasKey('caption', $audio->toPayload('+1')['audio']);

        $sticker = MediaMessage::fromId('media-1', 'sticker', 'Caption');
        $this->assertArrayNotHasKey('caption', $sticker->toPayload('+1')['sticker']);
    }

    public function test_filename_only_included_for_document(): void
    {
        $doc = MediaMessage::fromUrl('https://example.com/file.pdf', 'document', filename: 'invoice.pdf');
        $this->assertSame('invoice.pdf', $doc->toPayload('+1')['document']['filename']);

        $img = MediaMessage::fromUrl('https://example.com/img.jpg', filename: 'photo.jpg');
        $this->assertArrayNotHasKey('filename', $img->toPayload('+1')['image']);
    }

    public function test_to_payload_includes_required_fields(): void
    {
        $message = new MediaMessage('image', mediaId: 'media-123');
        $payload = $message->toPayload('+1234567890');

        $this->assertSame('whatsapp', $payload['messaging_product']);
        $this->assertSame('individual', $payload['recipient_type']);
        $this->assertSame('+1234567890', $payload['to']);
        $this->assertSame('image', $payload['type']);
    }

    public function test_fluent_setters_return_self(): void
    {
        $message = new MediaMessage('image');

        $this->assertSame($message, $message->type('video'));
        $this->assertSame($message, $message->caption('test'));
        $this->assertSame($message, $message->filename('file.pdf'));
    }

    public function test_type_setter_changes_payload_type(): void
    {
        $message = new MediaMessage('image');
        $message->type('video');
        $payload = $message->toPayload('+1');

        $this->assertSame('video', $payload['type']);
        $this->assertArrayHasKey('video', $payload);
        $this->assertArrayNotHasKey('image', $payload);
    }
}
