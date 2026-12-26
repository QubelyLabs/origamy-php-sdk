<?php

declare(strict_types=1);

namespace Origamy\Dispatcher;

use Origamy\LoggerInterface;

class DispatcherConfig
{
    public function __construct(
        public string          $endpoint = '',
        #[\SensitiveParameter]
        public string          $writeKey = '',
        public string          $version  = '3.0.0',
        public bool            $verbose  = false,
        public ?LoggerInterface $logger  = null,
    ) {}

    /** Keeps the write key out of var_dump() and print_r(). */
    public function __debugInfo(): array
    {
        return ['writeKey' => '[redacted]'] + get_object_vars($this);
    }
}
