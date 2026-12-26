<?php

declare(strict_types=1);

namespace Origamy;

class ScreenInfo implements \JsonSerializable
{
    public function __construct(
        public int $density = 0,
        public int $width   = 0,
        public int $height  = 0,
    ) {}

    public function jsonSerialize(): array
    {
        return array_filter([
            'density' => $this->density ?: null,
            'width'   => $this->width   ?: null,
            'height'  => $this->height  ?: null,
        ], fn ($v) => $v !== null);
    }
}
