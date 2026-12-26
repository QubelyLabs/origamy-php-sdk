<?php

declare(strict_types=1);

namespace Origamy\Tests;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/** Web SAPIs do not define STDERR and STDOUT; logging there used to throw. */
#[Group('http')]
class WebSapiTest extends TestCase
{
    public function testLoggingWorksOutsideTheCli(): void
    {
        $sock = stream_socket_server('tcp://127.0.0.1:0');
        $this->assertNotFalse($sock);
        $address = (string) stream_socket_get_name($sock, false);
        fclose($sock);

        $log     = (string) tempnam(sys_get_temp_dir(), 'origamy_web_');
        $process = proc_open(
            [PHP_BINARY, '-S', $address, __DIR__ . '/Helpers/web_app.php'],
            [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
            $pipes,
        );
        $this->assertIsResource($process);

        try {
            $body = false;
            for ($i = 0; $i < 100 && $body === false; $i++) {
                usleep(50_000);
                $body = @file_get_contents('http://' . $address . '/');
            }
        } finally {
            proc_terminate($process);
            proc_close($process);
            $logged = (string) file_get_contents($log);
            unlink($log);
        }

        $this->assertSame(
            ['sapi' => 'cli-server', 'stderrDefined' => false, 'delivered' => 1, 'failed' => 1],
            json_decode((string) $body, true),
        );
        $this->assertStringContainsString('origamy ERROR: direct log line 1', $logged);
        $this->assertStringContainsString('NOOP DISPATCHER', $logged);
    }
}
