<?php

declare(strict_types=1);

namespace Origamy;

class DeviceInfo implements \JsonSerializable
{
    public function __construct(
        public string $id            = '',
        public string $manufacturer  = '',
        public string $model         = '',
        public string $name          = '',
        public string $type          = '',
        public string $version       = '',
        public string $advertisingId = '',
    ) {}

    public function jsonSerialize(): array
    {
        return array_filter([
            'id'            => $this->id            ?: null,
            'manufacturer'  => $this->manufacturer  ?: null,
            'model'         => $this->model          ?: null,
            'name'          => $this->name           ?: null,
            'type'          => $this->type           ?: null,
            'version'       => $this->version        ?: null,
            'advertisingId' => $this->advertisingId  ?: null,
        ], fn ($v) => $v !== null);
    }
}
