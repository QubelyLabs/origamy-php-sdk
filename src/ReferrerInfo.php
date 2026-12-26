<?php

declare(strict_types=1);

namespace Origamy;

class ReferrerInfo implements \JsonSerializable
{
    public function __construct(
        public string $type = '',
        public string $name = '',
        public string $url  = '',
        public string $link = '',
    ) {}

    public function jsonSerialize(): array
    {
        return array_filter([
            'type' => $this->type ?: null,
            'name' => $this->name ?: null,
            'url'  => $this->url  ?: null,
            'link' => $this->link ?: null,
        ], fn ($v) => $v !== null);
    }
}
