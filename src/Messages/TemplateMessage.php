<?php

declare(strict_types=1);

namespace Larawhat\Messages;

use Larawhat\Messages\Contracts\MessageInterface;

class TemplateMessage implements MessageInterface
{
    const LANGUAGE_POLICY_DETERMINISTIC = 'deterministic';
    const LANGUAGE_POLICY_FALLBACK = 'fallback';

    /** @var array<string, mixed> */
    protected array $header = [];

    /** @var array<string, mixed> */
    protected array $body = [];

    /** @var array<string, mixed> */
    protected array $buttons = [];

    public function __construct(
        protected string $name,
        protected string $language = 'en_US',
        protected string $languagePolicy = self::LANGUAGE_POLICY_DETERMINISTIC,
    ) {}

    public function name(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function language(string $language, string $policy = self::LANGUAGE_POLICY_DETERMINISTIC): static
    {
        $this->language = $language;
        $this->languagePolicy = $policy;

        return $this;
    }

    public function addBodyParameter(string $value): static
    {
        $this->body['parameters'][] = ['type' => 'text', 'text' => $value];

        return $this;
    }

    /** @param array<string, mixed> $parameter */
    public function addHeaderParameter(array $parameter): static
    {
        $this->header['parameters'][] = $parameter;

        return $this;
    }

    public function addHeaderText(string $value): static
    {
        return $this->addHeaderParameter(['type' => 'text', 'text' => $value]);
    }

    public function addHeaderMedia(string $link, string $type = 'image'): static
    {
        return $this->addHeaderParameter(['type' => $type, $type => ['link' => $link]]);
    }

    public function addButtonParameter(string $subtype, string $value): static
    {
        $this->buttons['parameters'][] = ['type' => $subtype, $subtype => ['text' => $value]];

        return $this;
    }

    public function toPayload(string $to): array
    {
        $components = [];

        if ($this->header !== []) {
            $components[] = array_merge(['type' => 'header'], $this->header);
        }

        if ($this->body !== []) {
            $components[] = array_merge(['type' => 'body'], $this->body);
        }

        if ($this->buttons !== []) {
            $components[] = array_merge(['type' => 'button'], $this->buttons);
        }

        $template = [
            'name' => $this->name,
            'language' => [
                'code' => $this->language,
                'policy' => $this->languagePolicy,
            ],
        ];

        if ($components !== []) {
            $template['components'] = $components;
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'template',
            'template' => $template,
        ];
    }
}
