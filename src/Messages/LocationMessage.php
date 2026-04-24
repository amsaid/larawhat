<?php

declare(strict_types=1);

namespace Larawhat\Messages;

use Larawhat\Messages\Contracts\MessageInterface;

class LocationMessage implements MessageInterface
{
    public function __construct(
        protected float $latitude,
        protected float $longitude,
        protected ?string $name = null,
        protected ?string $address = null,
    ) {}

    public function coordinates(float $latitude, float $longitude): static
    {
        $this->latitude = $latitude;
        $this->longitude = $longitude;

        return $this;
    }

    public function place(string $name, string $address): static
    {
        $this->name = $name;
        $this->address = $address;

        return $this;
    }

    public function toPayload(string $to): array
    {
        $location = [
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
        ];

        if ($this->name !== null) {
            $location['name'] = $this->name;
        }
        if ($this->address !== null) {
            $location['address'] = $this->address;
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'location',
            'location' => $location,
        ];
    }
}
