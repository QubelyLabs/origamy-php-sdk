<?php

declare(strict_types=1);

namespace Origamy;

class OSInfo implements \JsonSerializable
{
    public function __construct(
        public string $name    = '',
        public string $version = '',
    ) {}

    public function jsonSerialize(): array
    {
        return array_filter([
            'name'    => $this->name    ?: null,
            'version' => $this->version ?: null,
        ], fn ($v) => $v !== null);
    }
}
