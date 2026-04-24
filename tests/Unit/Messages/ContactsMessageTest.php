<?php

declare(strict_types=1);

namespace Larawhat\Tests\Unit\Messages;

use Larawhat\Messages\ContactsMessage;
use PHPUnit\Framework\TestCase;

class ContactsMessageTest extends TestCase
{
    public function test_empty_contacts_payload(): void
    {
        $message = new ContactsMessage;
        $payload = $message->toPayload('+1234567890');

        $this->assertSame('whatsapp', $payload['messaging_product']);
        $this->assertSame('individual', $payload['recipient_type']);
        $this->assertSame('+1234567890', $payload['to']);
        $this->assertSame('contacts', $payload['type']);
        $this->assertSame([], $payload['contacts']);
    }

    public function test_add_person_creates_proper_contact(): void
    {
        $message = new ContactsMessage;
        $message->addPerson('John Doe', '+15551234567');

        $payload = $message->toPayload('+1');

        $this->assertCount(1, $payload['contacts']);
        $contact = $payload['contacts'][0];
        $this->assertSame('John Doe', $contact['name']['formatted_name']);
        $this->assertCount(1, $contact['phones']);
        $this->assertSame('+15551234567', $contact['phones'][0]['phone']);
        $this->assertSame('WORK', $contact['phones'][0]['type']);
    }

    public function test_add_person_with_wa_id(): void
    {
        $message = new ContactsMessage;
        $message->addPerson('Jane Doe', '+15559876543', 'wa-id-123');

        $payload = $message->toPayload('+1');

        $this->assertSame('wa-id-123', $payload['contacts'][0]['phones'][0]['wa_id']);
    }

    public function test_add_person_without_wa_id_does_not_include_wa_id_key(): void
    {
        $message = new ContactsMessage;
        $message->addPerson('John', '+123');

        $payload = $message->toPayload('+1');

        $this->assertArrayNotHasKey('wa_id', $payload['contacts'][0]['phones'][0]);
    }

    public function test_add_custom_contact_array(): void
    {
        $message = new ContactsMessage;
        $result = $message->addContact([
            'name' => ['formatted_name' => 'Custom'],
            'emails' => [['email' => 'test@example.com']],
        ]);

        $this->assertSame($message, $result);
        $payload = $message->toPayload('+1');
        $this->assertCount(1, $payload['contacts']);
        $this->assertSame('Custom', $payload['contacts'][0]['name']['formatted_name']);
        $this->assertSame('test@example.com', $payload['contacts'][0]['emails'][0]['email']);
    }

    public function test_multiple_contacts(): void
    {
        $message = new ContactsMessage;
        $message->addPerson('Alice', '+111');
        $message->addPerson('Bob', '+222');

        $payload = $message->toPayload('+1');

        $this->assertCount(2, $payload['contacts']);
        $this->assertSame('Alice', $payload['contacts'][0]['name']['formatted_name']);
        $this->assertSame('Bob', $payload['contacts'][1]['name']['formatted_name']);
    }
}
