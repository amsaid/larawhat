<?php

declare(strict_types=1);

namespace Larawhat\Messages;

use Larawhat\Messages\Contracts\MessageInterface;

class ContactsMessage implements MessageInterface
{
    /** @var array<int, array<string, mixed>> */
    protected array $contacts = [];

    /** @param array<string, mixed> $contact */
    public function addContact(array $contact): static
    {
        $this->contacts[] = $contact;

        return $this;
    }

    public function addPerson(string $fullName, string $phone, ?string $waId = null): static
    {
        $contact = [
            'name' => [
                'formatted_name' => $fullName,
            ],
            'phones' => [
                [
                    'phone' => $phone,
                    'type' => 'WORK',
                ],
            ],
        ];

        if ($waId !== null) {
            $contact['phones'][0]['wa_id'] = $waId;
        }

        return $this->addContact($contact);
    }

    public function toPayload(string $to): array
    {
        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'contacts',
            'contacts' => $this->contacts,
        ];
    }
}
