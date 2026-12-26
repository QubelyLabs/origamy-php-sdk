<?php

declare(strict_types=1);

namespace Origamy;

class AppInfo implements \JsonSerializable
{
    public function __construct(
        public string $name      = '',
        public string $version   = '',
        public string $build     = '',
        public string $namespace = '',
    ) {}

    public function jsonSerialize(): array
    {
        return array_filter([
            'name'      => $this->name      ?: null,
            'version'   => $this->version   ?: null,
            'build'     => $this->build     ?: null,
            'namespace' => $this->namespace ?: null,
        ], fn ($v) => $v !== null);
    }
}
