<?php

declare(strict_types=1);

namespace Origamy;

class StdLogger implements LoggerInterface
{
    public function logf(string $format, mixed ...$args): void
    {
        $this->write('origamy INFO: ' . vsprintf($format, $args));
    }

    public function errorf(string $format, mixed ...$args): void
    {
        $this->write('origamy ERROR: ' . vsprintf($format, $args));
    }

    private function write(string $line): void
    {
        // STDERR is only defined in the CLI. Elsewhere (php-fpm, Apache) use
        // the server's error log.
        if (defined('STDERR')) {
            fwrite(STDERR, $line . "\n");
        } else {
            error_log($line);
        }
    }
}
