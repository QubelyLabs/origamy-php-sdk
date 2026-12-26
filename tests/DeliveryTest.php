<?php

declare(strict_types=1);

namespace Origamy\Tests;

use Origamy\AnalyticsClient;
use Origamy\Config;
use Origamy\Dispatcher\DispatcherConfig;
use Origamy\Dispatcher\DispatcherInterface;
use Origamy\Dispatcher\HttpDispatcher;
use Origamy\Exceptions\DispatchException;
use Origamy\LoggerInterface;
use Origamy\Messages\Track;
use Origamy\Properties;
use Origamy\SegmentsClient;
use Origamy\Tests\Helpers\MockDispatcher;
use Origamy\Tests\Helpers\SegmentsMockServer;
use Origamy\Tests\Helpers\TestCallback;
use Origamy\Traits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/** Retries, callbacks, logging failures and keeping keys out of dumps. */
class DeliveryTest extends TestCase
{
    /** @param array<string, mixed> $config */
    private function client(DispatcherInterface $dispatcher, array $config = []): AnalyticsClient
    {
        [$client, $err] = AnalyticsClient::newWithConfig('wk_secret', new Config(...$config + [
            'dispatcher' => $dispatcher,
            'logger'     => $this->silentLogger(),
            'retryAfter' => static fn (int $n): int => 0,
        ]));
        $this->assertNull($err);
        return $client;
    }

    private function silentLogger(): LoggerInterface
    {
        return new class implements LoggerInterface {
            public function logf(string $format, mixed ...$args): void {}
            public function errorf(string $format, mixed ...$args): void {}
        };
    }

    /** Fails the first $failures sends, then succeeds. */
    private function flakyDispatcher(int $failures): DispatcherInterface
    {
        return new class($failures) implements DispatcherInterface {
            public int $sends = 0;
            public function __construct(private int $failures) {}
            public function send(string $payload): void
            {
                if (++$this->sends <= $this->failures) {
                    throw new \RuntimeException('connection reset');
                }
            }
            public function close(): void {}
        };
    }

    // -----------------------------------------------------------------------
    // Retries
    // -----------------------------------------------------------------------

    public function testCloseRetriesUntilDelivered(): void
    {
        $delivered  = 0;
        $dispatcher = $this->flakyDispatcher(2);
        $client     = $this->client($dispatcher, [
            'callback' => new TestCallback(function () use (&$delivered): void { $delivered++; }),
        ]);

        $client->enqueue(new Track('E', 'u1'));
        $client->close();

        $this->assertSame(3, $dispatcher->sends);
        $this->assertSame(1, $delivered);
    }

    #[RunInSeparateProcess]
    public function testCloseIsBounded(): void
    {
        require __DIR__ . '/Helpers/usleep_spy.php';
        $dispatcher = $this->flakyDispatcher(PHP_INT_MAX);
        $client     = $this->client($dispatcher, ['retryAfter' => static fn (int $n): int => 60_000]);

        $client->enqueue(new Track('E', 'u1'));
        $client->close();

        $this->assertSame(3, $dispatcher->sends);
        $this->assertSame([1_000_000, 1_000_000], $GLOBALS['origamy_sleeps']);
    }

    public function testCloseDoesNotRetryASlowFailure(): void
    {
        $dispatcher = new class implements DispatcherInterface {
            public int $sends = 0;
            public function send(string $payload): void
            {
                $this->sends++;
                usleep(3_050_000);
                throw new \RuntimeException('timed out');
            }
            public function close(): void {}
        };
        $client = $this->client($dispatcher);

        $client->enqueue(new Track('E', 'u1'));
        $client->close();

        $this->assertSame(1, $dispatcher->sends);
    }

    /** @return array<string, array{int, int}> */
    public static function statuses(): array
    {
        return [
            '302' => [302, 1],
            '400' => [400, 1],
            '401' => [401, 1],
            '413' => [413, 1],
            '408' => [408, 10],
            '429' => [429, 10],
            '500' => [500, 10],
            '503' => [503, 10],
        ];
    }

    #[Group('http')]
    #[DataProvider('statuses')]
    public function testOnlyTransientStatusesAreRetried(int $status, int $requests): void
    {
        $server = new SegmentsMockServer();
        try {
            $headers = $status === 302 ? ['Location' => '/elsewhere'] : [];
            $server->start([['status' => $status, 'body' => '{}', 'headers' => $headers]]);
            $failure = null;
            $client  = $this->client(
                new HttpDispatcher(new DispatcherConfig(endpoint: $server->getUrl(), writeKey: 'wk')),
                [
                    'batchSize' => 1,
                    'callback'  => new TestCallback(null, function ($m, \Throwable $e) use (&$failure): void { $failure = $e; }),
                ],
            );

            // batchSize 1: every try happens inside enqueue().
            $client->enqueue(new Track('E', 'u1'));

            $this->assertCount($requests, $server->requests());
            $this->assertInstanceOf(DispatchException::class, $failure);
            $this->assertSame($status, $failure->statusCode);
            $client->close();
        } finally {
            $server->stop();
        }
    }

    public function testConnectionFailureIsRetryable(): void
    {
        try {
            (new HttpDispatcher(new DispatcherConfig(endpoint: 'http://127.0.0.1:1')))->send('{}');
            $this->fail('expected DispatchException');
        } catch (DispatchException $e) {
            $this->assertSame(0, $e->statusCode);
            $this->assertTrue($e->retryable);
        }
    }

    public function testNonHttpEndpointIsRefused(): void
    {
        $dir = sys_get_temp_dir() . '/origamy_' . bin2hex(random_bytes(6));
        mkdir($dir . '/v1', recursive: true);
        touch($dir . '/v1/batch');
        try {
            (new HttpDispatcher(new DispatcherConfig(endpoint: 'file://' . $dir)))->send('{}');
            $this->fail('expected DispatchException');
        } catch (DispatchException $e) {
            $this->assertFalse($e->retryable);
        } finally {
            unlink($dir . '/v1/batch');
            rmdir($dir . '/v1');
            rmdir($dir);
        }
    }

    // -----------------------------------------------------------------------
    // Host application code that throws
    // -----------------------------------------------------------------------

    public function testThrowingSuccessCallbackDoesNotResend(): void
    {
        $calls  = 0;
        $mock   = new MockDispatcher();
        $client = $this->client($mock, [
            'callback' => new TestCallback(function () use (&$calls): void {
                $calls++;
                throw new \LogicException('callback bug');
            }),
        ]);

        $client->enqueue(new Track('A', 'u1'));
        $client->enqueue(new Track('B', 'u1'));
        $client->close();

        $this->assertSame(1, $mock->sendCount);
        $this->assertSame(2, $calls, 'one failing callback must not skip the next');
    }

    public function testThrowingFailureCallbackDoesNotEscape(): void
    {
        $calls       = 0;
        $mock        = new MockDispatcher();
        $mock->error = new DispatchException('400 response from API', 400, false);
        $client      = $this->client($mock, [
            'callback' => new TestCallback(null, function () use (&$calls): void {
                $calls++;
                throw new \LogicException('callback bug');
            }),
        ]);

        $client->enqueue(new Track('A', 'u1'));
        $client->close();

        $this->assertSame(1, $calls);
    }

    #[Group('http')]
    public function testThrowingLoggerDoesNotBreakDelivery(): void
    {
        $logger = new class implements LoggerInterface {
            public function logf(string $format, mixed ...$args): void { throw new \Error('logger bug'); }
            public function errorf(string $format, mixed ...$args): void { throw new \Error('logger bug'); }
        };
        $server = new SegmentsMockServer();
        try {
            $server->start();
            [$client] = AnalyticsClient::newWithConfig('wk', new Config(
                endpoint: $server->getUrl(),
                logger:   $logger,
                verbose:  true,
            ));

            $client->enqueue(new Track('A', 'u1'));
            $client->enqueue(new Track('NaN', 'u1', properties: (new Properties())->set('x', NAN)));
            $client->close();

            $this->assertCount(1, $server->requests());
        } finally {
            $server->stop();
        }
    }

    // -----------------------------------------------------------------------
    // Payload
    // -----------------------------------------------------------------------

    public function testInvalidUtf8IsSubstituted(): void
    {
        $mock   = new MockDispatcher();
        $client = $this->client($mock);

        $client->enqueue(new Track('Search', 'u1', properties: (new Properties())->set('q', "caf\xE9")));
        $client->close();

        $this->assertSame("caf\u{FFFD}", $mock->getDecoded()['batch'][0]['properties']['q']);
    }

    public function testBatchSizeIsClampedToTheApiMaximum(): void
    {
        $mock   = new MockDispatcher();
        $client = $this->client($mock, ['batchSize' => 10_000]);

        for ($i = 0; $i < 501; $i++) {
            $client->enqueue(new Track('E', 'u1'));
        }
        $client->close();

        $this->assertCount(500, $mock->getDecoded(0)['batch']);
        $this->assertCount(1, $mock->getDecoded(1)['batch']);
    }

    public function testCreatedAtIsConvertedToUtc(): void
    {
        $date   = new \DateTime('2024-01-01T00:30:00', new \DateTimeZone('Africa/Lagos'));
        $traits = (new Traits())->setCreatedAt($date);

        $this->assertSame('2023-12-31T23:30:00Z', $traits->get('createdAt'));
        $this->assertSame('2024-01-01T00:30:00+01:00', $date->format(DATE_ATOM), 'the caller\'s date changed');
    }

    public function testBirthdayKeepsItsCalendarDay(): void
    {
        $date = new \DateTimeImmutable('1990-05-01', new \DateTimeZone('Africa/Lagos'));

        $this->assertSame('1990-05-01T00:00:00Z', (new Traits())->setBirthday($date)->get('birthday'));
    }

    // -----------------------------------------------------------------------
    // Keys stay out of dumps and stack traces
    // -----------------------------------------------------------------------

    public function testKeysAreRedactedFromDumps(): void
    {
        $config = new DispatcherConfig(writeKey: 'wk_secret');
        [$client] = AnalyticsClient::newWithConfig('wk_secret', new Config());

        foreach ([$config, new HttpDispatcher($config), $client, new SegmentsClient('wk_secret')] as $object) {
            ob_start();
            var_dump($object);
            $dump = ob_get_clean() . print_r($object, true);

            $this->assertStringNotContainsString('wk_secret', $dump, get_class($object));
            $this->assertStringContainsString('[redacted]', $dump);
        }
        $this->assertSame('wk_secret', $config->writeKey);
    }

    public function testKeysAreRedactedFromStackTraces(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');
        $calls    = [
            static fn () => new SegmentsClient('wk_secret', timeoutSeconds: 'x'),
            static fn () => new DispatcherConfig(writeKey: 'wk_secret', verbose: 'x'),
            static fn () => new AnalyticsClient('wk_secret', 'x'),
            static fn () => AnalyticsClient::newWithConfig('wk_secret', 'x'),
        ];
        try {
            foreach ($calls as $call) {
                try {
                    $call();
                    $this->fail('expected TypeError');
                } catch (\TypeError $e) {
                    $trace = print_r(array_slice($e->getTrace(), 0, 1), true);
                    $this->assertStringContainsString('SensitiveParameterValue', $trace);
                    $this->assertStringNotContainsString('wk_secret', $trace);
                }
            }
        } finally {
            ini_set('zend.exception_ignore_args', (string) $previous);
        }
    }
}
