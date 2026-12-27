<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures;

use RuntimeException;

/**
 * Records what the state machine does, in order, so tests can assert on it.
 *
 * Tests can also make any recorded step throw, to exercise rollback.
 */
final class Trace
{
    public static array $log = [];

    private static array $failOn = [];

    public static function record(string $step): void
    {
        self::$log[] = $step;

        if (in_array($step, self::$failOn, true)) {
            throw new RuntimeException("Failed on purpose at: {$step}");
        }
    }

    public static function failOn(string $step): void
    {
        self::$failOn[] = $step;
    }

    public static function reset(): void
    {
        self::$log = [];
        self::$failOn = [];
    }
}
