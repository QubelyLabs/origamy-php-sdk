<?php

declare(strict_types=1);

namespace Origamy;

class LocationInfo implements \JsonSerializable
{
    public function __construct(
        public string $city      = '',
        public string $country   = '',
        public string $region    = '',
        public float  $latitude  = 0.0,
        public float  $longitude = 0.0,
        public float  $speed     = 0.0,
    ) {}

    public function jsonSerialize(): array
    {
        return array_filter([
            'city'      => $this->city      ?: null,
            'country'   => $this->country   ?: null,
            'region'    => $this->region    ?: null,
            'latitude'  => $this->latitude  !== 0.0 ? $this->latitude  : null,
            'longitude' => $this->longitude !== 0.0 ? $this->longitude : null,
            'speed'     => $this->speed     !== 0.0 ? $this->speed     : null,
        ], fn ($v) => $v !== null);
    }
}
