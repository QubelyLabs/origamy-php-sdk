<?php

declare(strict_types=1);

namespace Origamy;

/**
 * Replaces usleep() for code in the Origamy namespace: records the waits
 * instead of waiting. Only load it in a test that runs in its own process.
 */
$GLOBALS['origamy_sleeps'] = [];

function usleep(int $microseconds): void
{
    $GLOBALS['origamy_sleeps'][] = $microseconds;
}
