<?php

declare(strict_types=1);

/**
 * A page that uses the SDK, run by WebSapiTest outside the CLI SAPI, where
 * STDERR and STDOUT are not defined. Prints what happened as JSON.
 */

use Origamy\AnalyticsClient;
use Origamy\Config;
use Origamy\Dispatcher\DispatcherConfig;
use Origamy\Dispatcher\DispatcherInterface;
use Origamy\Dispatcher\NoopDispatcher;
use Origamy\Messages\Track;
use Origamy\StdLogger;
use Origamy\Tests\Helpers\TestCallback;

require __DIR__ . '/../../vendor/autoload.php';

$out = ['sapi' => PHP_SAPI, 'stderrDefined' => defined('STDERR'), 'delivered' => 0, 'failed' => 0];

try {
    (new StdLogger())->errorf('direct log line %d', 1);

    $callback = new TestCallback(
        function () use (&$out): void { $out['delivered']++; },
        function () use (&$out): void { $out['failed']++; },
    );
    $failing = new class implements DispatcherInterface {
        public function send(string $payload): void { throw new \RuntimeException('down'); }
        public function close(): void {}
    };

    foreach ([new NoopDispatcher(new DispatcherConfig()), $failing] as $dispatcher) {
        [$client] = AnalyticsClient::newWithConfig('wk', new Config(
            dispatcher: $dispatcher,
            callback:   $callback,
            verbose:    true,
            retryAfter: static fn (int $n): int => 0,
        ));
        $client->enqueue(new Track('Viewed', 'u1'));
        $client->close();
    }
} catch (\Throwable $e) {
    $out['error'] = get_class($e) . ': ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($out);
