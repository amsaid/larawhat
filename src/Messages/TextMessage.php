<?php

declare(strict_types=1);

namespace Larawhat\Messages;

use Larawhat\Messages\Contracts\MessageInterface;

class TextMessage implements MessageInterface
{
    public function __construct(
        protected string $body,
        protected bool $previewUrl = false,
    ) {}

    public function body(string $body): static
    {
        $this->body = $body;

        return $this;
    }

    public function previewUrl(bool $enabled = true): static
    {
        $this->previewUrl = $enabled;

        return $this;
    }

    public function toPayload(string $to): array
    {
        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => [
                'preview_url' => $this->previewUrl,
                'body' => $this->body,
            ],
        ];
    }
}
