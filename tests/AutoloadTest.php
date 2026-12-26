<?php

declare(strict_types=1);

namespace Origamy\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AutoloadTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function classes(): iterable
    {
        foreach ([
            'Product', 'AppInfo', 'CampaignInfo', 'DeviceInfo', 'LibraryInfo', 'LocationInfo',
            'NetworkInfo', 'OSInfo', 'PageInfo', 'ReferrerInfo', 'ScreenInfo',
        ] as $class) {
            yield $class => [$class];
        }
    }

    /** Runs in a fresh process: here, other tests may have loaded the class already. */
    #[DataProvider('classes')]
    public function testClassLoadsOnItsOwn(string $class): void
    {
        $code = sprintf(
            'require %s; echo get_class(new \Origamy\%s());',
            var_export(dirname(__DIR__) . '/vendor/autoload.php', true),
            $class,
        );
        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1', $output, $exit);

        $this->assertSame('Origamy\\' . $class, implode("\n", $output));
        $this->assertSame(0, $exit);
    }
}
