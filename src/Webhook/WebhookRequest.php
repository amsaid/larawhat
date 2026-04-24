<?php

declare(strict_types=1);

namespace Larawhat\Webhook;

class WebhookRequest
{
    /** @param array<string, mixed> $payload */
    public function __construct(
        protected array $payload,
    ) {}

    /**
     * Get the raw payload.
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return $this->payload;
    }

    /**
     * Determine if this is a valid WhatsApp webhook payload.
     */
    public function isValid(): bool
    {
        return isset($this->payload['entry'][0]['changes'][0]['value']);
    }

    /**
     * Get the entry object.
     * @return array<string, mixed>|null
     */
    public function entry(): ?array
    {
        return $this->payload['entry'][0] ?? null;
    }

    /**
     * Get the change value object (contains messages, statuses, etc.).
     * @return array<string, mixed>|null
     */
    public function value(): ?array
    {
        return $this->payload['entry'][0]['changes'][0]['value'] ?? null;
    }

    /**
     * Get the field name (e.g. "messages").
     */
    public function field(): ?string
    {
        return $this->payload['entry'][0]['changes'][0]['field'] ?? null;
    }

    /**
     * Get the metadata object (phone_number_id, display_phone_number).
     * @return array<string, mixed>|null
     */
    public function metadata(): ?array
    {
        return $this->value()['metadata'] ?? null;
    }

    /**
     * Get the phone number ID that received the message.
     */
    public function phoneNumberId(): ?string
    {
        return $this->metadata()['phone_number_id'] ?? null;
    }

    /**
     * Get incoming messages.
     * @return array<int, array<string, mixed>>
     */
    public function messages(): array
    {
        return $this->value()['messages'] ?? [];
    }

    /**
     * Get status updates (delivery receipts, read receipts).
     * @return array<int, array<string, mixed>>
     */
    public function statuses(): array
    {
        return $this->value()['statuses'] ?? [];
    }

    /**
     * Get the first incoming message if available.
     * @return array<string, mixed>|null
     */
    public function message(): ?array
    {
        return $this->messages()[0] ?? null;
    }

    /**
     * Get the sender's phone number from the first message.
     */
    public function from(): ?string
    {
        return $this->message()['from'] ?? null;
    }

    /**
     * Get the message type (text, image, interactive, etc.).
     */
    public function messageType(): ?string
    {
        return $this->message()['type'] ?? null;
    }

    /**
     * Get the text body of an incoming text message.
     */
    public function textBody(): ?string
    {
        return $this->message()['text']['body'] ?? null;
    }

    /**
     * Get the interactive reply details (button or list selection).
     * @return array<string, mixed>|null
     */
    public function interactiveReply(): ?array
    {
        $msg = $this->message();

        if ($msg === null || ($msg['type'] ?? null) !== 'interactive') {
            return null;
        }

        $interactive = $msg['interactive'] ?? [];

        return $interactive['button_reply'] ?? $interactive['list_reply'] ?? null;
    }

    /**
     * Get changes in profile or phone number.
     * @return array<string, mixed>|null
     */
    public function profileChanges(): ?array
    {
        $value = $this->value();

        if ($value === null) {
            return null;
        }

        // Remove message/status/meta keys if present, return the rest
        unset($value['messages'], $value['statuses'], $value['metadata'], $value['messaging_product'], $value['contacts']);

        return $value !== [] ? $value : null;
    }
}
