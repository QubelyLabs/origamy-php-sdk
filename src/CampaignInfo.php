<?php

declare(strict_types=1);

namespace Origamy;

class CampaignInfo implements \JsonSerializable
{
    public function __construct(
        public string $name    = '',
        public string $source  = '',
        public string $medium  = '',
        public string $term    = '',
        public string $content = '',
    ) {}

    public function jsonSerialize(): array
    {
        return array_filter([
            'name'    => $this->name    ?: null,
            'source'  => $this->source  ?: null,
            'medium'  => $this->medium  ?: null,
            'term'    => $this->term    ?: null,
            'content' => $this->content ?: null,
        ], fn ($v) => $v !== null);
    }
}
