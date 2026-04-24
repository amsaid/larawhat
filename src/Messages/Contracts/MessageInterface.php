<?php

declare(strict_types=1);

namespace Larawhat\Messages\Contracts;

interface MessageInterface
{
    /**
     * Convert the message to the WhatsApp Cloud API payload array.
     *
     * @param  string  $to  The recipient's phone number
     * @return array<string, mixed>
     */
    public function toPayload(string $to): array;
}
