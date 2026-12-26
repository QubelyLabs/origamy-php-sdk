<?php

declare(strict_types=1);

namespace Origamy;

class PageInfo implements \JsonSerializable
{
    public function __construct(
        public string $hash     = '',
        public string $path     = '',
        public string $referrer = '',
        public string $search   = '',
        public string $title    = '',
        public string $url      = '',
    ) {}

    public function jsonSerialize(): array
    {
        return array_filter([
            'hash'     => $this->hash     ?: null,
            'path'     => $this->path     ?: null,
            'referrer' => $this->referrer ?: null,
            'search'   => $this->search   ?: null,
            'title'    => $this->title    ?: null,
            'url'      => $this->url      ?: null,
        ], fn ($v) => $v !== null);
    }
}
