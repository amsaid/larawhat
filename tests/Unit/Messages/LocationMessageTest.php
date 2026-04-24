<?php

declare(strict_types=1);

namespace Larawhat\Tests\Unit\Messages;

use Larawhat\Messages\LocationMessage;
use PHPUnit\Framework\TestCase;

class LocationMessageTest extends TestCase
{
    public function test_basic_location_payload(): void
    {
        $message = new LocationMessage(40.7128, -74.0060);
        $payload = $message->toPayload('+1234567890');

        $this->assertSame('whatsapp', $payload['messaging_product']);
        $this->assertSame('individual', $payload['recipient_type']);
        $this->assertSame('+1234567890', $payload['to']);
        $this->assertSame('location', $payload['type']);
        $this->assertSame(40.7128, $payload['location']['latitude']);
        $this->assertSame(-74.0060, $payload['location']['longitude']);
    }

    public function test_location_with_name_and_address(): void
    {
        $message = new LocationMessage(40.7128, -74.0060, 'New York', 'NY, USA');
        $payload = $message->toPayload('+1');

        $this->assertSame('New York', $payload['location']['name']);
        $this->assertSame('NY, USA', $payload['location']['address']);
    }

    public function test_location_without_optional_fields(): void
    {
        $message = new LocationMessage(51.5074, -0.1278);
        $payload = $message->toPayload('+1');

        $this->assertArrayNotHasKey('name', $payload['location']);
        $this->assertArrayNotHasKey('address', $payload['location']);
    }

    public function test_coordinates_can_be_updated_fluently(): void
    {
        $message = new LocationMessage(0, 0);
        $result = $message->coordinates(48.8566, 2.3522);

        $this->assertSame($message, $result);
        $payload = $message->toPayload('+1');
        $this->assertSame(48.8566, $payload['location']['latitude']);
        $this->assertSame(2.3522, $payload['location']['longitude']);
    }

    public function test_place_can_be_set_fluently(): void
    {
        $message = new LocationMessage(0, 0);
        $result = $message->place('Eiffel Tower', 'Paris, France');

        $this->assertSame($message, $result);
        $payload = $message->toPayload('+1');
        $this->assertSame('Eiffel Tower', $payload['location']['name']);
        $this->assertSame('Paris, France', $payload['location']['address']);
    }

    public function test_negative_coordinates(): void
    {
        $message = new LocationMessage(-33.8688, 151.2093);
        $payload = $message->toPayload('+1');

        $this->assertSame(-33.8688, $payload['location']['latitude']);
        $this->assertSame(151.2093, $payload['location']['longitude']);
    }
}
