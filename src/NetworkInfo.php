<?php

declare(strict_types=1);

namespace Origamy;

class NetworkInfo implements \JsonSerializable
{
    public function __construct(
        public bool   $bluetooth = false,
        public bool   $cellular  = false,
        public bool   $wifi      = false,
        public string $carrier   = '',
    ) {}

    public function jsonSerialize(): array
    {
        return array_filter([
            'bluetooth' => $this->bluetooth ?: null,
            'cellular'  => $this->cellular  ?: null,
            'wifi'      => $this->wifi      ?: null,
            'carrier'   => $this->carrier   ?: null,
        ], fn ($v) => $v !== null);
    }
}
