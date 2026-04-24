<?php

declare(strict_types=1);

namespace Larawhat\Messages;

use Larawhat\Exceptions\InvalidArgumentException;
use Larawhat\Messages\Contracts\MessageInterface;

class MediaMessage implements MessageInterface
{
    const TYPE_IMAGE = 'image';
    const TYPE_AUDIO = 'audio';
    const TYPE_VIDEO = 'video';
    const TYPE_DOCUMENT = 'document';
    const TYPE_STICKER = 'sticker';

    /** @var array<string> */
    protected static array $allowedTypes = [
        self::TYPE_IMAGE,
        self::TYPE_AUDIO,
        self::TYPE_VIDEO,
        self::TYPE_DOCUMENT,
        self::TYPE_STICKER,
    ];

    public function __construct(
        protected string $type = self::TYPE_IMAGE,
        protected ?string $mediaId = null,
        protected ?string $link = null,
        protected ?string $caption = null,
        protected ?string $filename = null,
    ) {
        if (! in_array($type, self::$allowedTypes, true)) {
            throw new InvalidArgumentException(
                "Invalid media type [{$type}]. Allowed: ".implode(', ', self::$allowedTypes)
            );
        }
    }

    public static function fromId(string $mediaId, string $type = self::TYPE_IMAGE, ?string $caption = null): static
    {
        return new static(type: $type, mediaId: $mediaId, caption: $caption);
    }

    public static function fromUrl(string $link, string $type = self::TYPE_IMAGE, ?string $caption = null, ?string $filename = null): static
    {
        return new static(type: $type, link: $link, caption: $caption, filename: $filename);
    }

    public function type(string $type): static
    {
        if (! in_array($type, self::$allowedTypes, true)) {
            throw new InvalidArgumentException(
                "Invalid media type [{$type}]. Allowed: ".implode(', ', self::$allowedTypes)
            );
        }

        $this->type = $type;

        return $this;
    }

    public function caption(string $caption): static
    {
        $this->caption = $caption;

        return $this;
    }

    public function filename(string $filename): static
    {
        $this->filename = $filename;

        return $this;
    }

    public function toPayload(string $to): array
    {
        $media = [];

        if ($this->mediaId !== null) {
            $media['id'] = $this->mediaId;
        } elseif ($this->link !== null) {
            $media['link'] = $this->link;
        }

        if ($this->caption !== null && $this->type !== self::TYPE_AUDIO && $this->type !== self::TYPE_STICKER) {
            $media['caption'] = $this->caption;
        }

        if ($this->filename !== null && $this->type === self::TYPE_DOCUMENT) {
            $media['filename'] = $this->filename;
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => $this->type,
            $this->type => $media,
        ];
    }
}
