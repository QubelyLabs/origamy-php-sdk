<?php

declare(strict_types=1);

namespace Origamy;

/** Represents a product in the E-commerce API. */
class Product implements \JsonSerializable
{
    public function __construct(
        public string $id    = '',
        public string $sku   = '',
        public string $name  = '',
        public float  $price = 0.0,
    ) {}

    public function jsonSerialize(): array
    {
        $data = ['price' => $this->price];
        if ($this->id   !== '') $data['id']   = $this->id;
        if ($this->sku  !== '') $data['sku']  = $this->sku;
        if ($this->name !== '') $data['name'] = $this->name;
        return $data;
    }
}
