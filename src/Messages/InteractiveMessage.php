<?php

declare(strict_types=1);

namespace Larawhat\Messages;

use Larawhat\Exceptions\InvalidArgumentException;
use Larawhat\Messages\Contracts\MessageInterface;

class InteractiveMessage implements MessageInterface
{
    const TYPE_BUTTON = 'button';
    const TYPE_LIST = 'list';
    const TYPE_FLOW = 'flow';
    const TYPE_CATALOG = 'catalog';
    const TYPE_PRODUCT = 'product';
    const TYPE_PRODUCT_LIST = 'product_list';

    /** @var array<string, mixed> */
    protected array $action = [];

    /** @var array<string, mixed> */
    protected array $header = [];

    /** @var array<string, mixed> */
    protected array $body = [];

    /** @var array<string, mixed> */
    protected array $footer = [];

    public function __construct(
        protected string $type = self::TYPE_BUTTON,
    ) {
        if (! in_array($type, [
            self::TYPE_BUTTON,
            self::TYPE_LIST,
            self::TYPE_FLOW,
            self::TYPE_CATALOG,
            self::TYPE_PRODUCT,
            self::TYPE_PRODUCT_LIST,
        ], true)) {
            throw new InvalidArgumentException("Invalid interactive type [{$type}].");
        }
    }

    /**
     * @param  string  $body  Message body text
     * @param  array<array{id: string, title: string}>  $buttons  Array of buttons with id and title
     * @param  string|null  $header  Optional header text
     * @param  string|null  $footer  Optional footer text
     */
    public static function buttons(string $body, array $buttons, ?string $header = null, ?string $footer = null): static
    {
        $instance = new static(self::TYPE_BUTTON);
        $instance->body = ['text' => $body];

        if ($header !== null) {
            $instance->header = ['type' => 'text', 'text' => $header];
        }
        if ($footer !== null) {
            $instance->footer = ['text' => $footer];
        }

        $instance->action = [
            'buttons' => array_map(fn (array $btn) => [
                'type' => 'reply',
                'reply' => ['id' => $btn['id'], 'title' => $btn['title']],
            ], $buttons),
        ];

        return $instance;
    }

    /**
     * @param  array<int, array{title: string, rows: array<int, array{id: string, title: string, description?: string}>}>  $sections
     */
    public static function list(string $body, string $buttonText, array $sections, ?string $header = null, ?string $footer = null): static
    {
        $instance = new static(self::TYPE_LIST);
        $instance->body = ['text' => $body];

        if ($header !== null) {
            $instance->header = ['type' => 'text', 'text' => $header];
        }
        if ($footer !== null) {
            $instance->footer = ['text' => $footer];
        }

        $instance->action = [
            'button' => $buttonText,
            'sections' => $sections,
        ];

        return $instance;
    }

    public function header(string $type, string $content): static
    {
        $this->header = $type === 'text'
            ? ['type' => 'text', 'text' => $content]
            : ['type' => $type, $type => ['link' => $content]];

        return $this;
    }

    public function body(string $text): static
    {
        $this->body = ['text' => $text];

        return $this;
    }

    public function footer(string $text): static
    {
        $this->footer = ['text' => $text];

        return $this;
    }

    public function toPayload(string $to): array
    {
        $interactive = [
            'type' => $this->type,
            'action' => $this->action,
        ];

        if ($this->header !== []) {
            $interactive['header'] = $this->header;
        }
        if ($this->body !== []) {
            $interactive['body'] = $this->body;
        }
        if ($this->footer !== []) {
            $interactive['footer'] = $this->footer;
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'interactive',
            'interactive' => $interactive,
        ];
    }
}
