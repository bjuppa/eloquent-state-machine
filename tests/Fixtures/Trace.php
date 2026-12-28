<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures;

use Closure;
use RuntimeException;

/**
 * Records what the state machine does, in order, so tests can assert on it.
 *
 * Tests can also make any recorded step throw, to exercise rollback,
 * or run a callback at a step, to observe the database at that point.
 */
final class Trace
{
    /**
     * @var array<int, string>
     */
    public static array $log = [];

    /**
     * @var array<int, string>
     */
    private static array $failOn = [];

    /**
     * @var array<string, Closure(): void>
     */
    private static array $callbacks = [];

    public static function record(string $step): void
    {
        self::$log[] = $step;

        if (isset(self::$callbacks[$step])) {
            (self::$callbacks[$step])();
        }

        if (in_array($step, self::$failOn, true)) {
            throw new RuntimeException("Failed on purpose at: {$step}");
        }
    }

    public static function failOn(string $step): void
    {
        self::$failOn[] = $step;
    }

    public static function on(string $step, Closure $callback): void
    {
        self::$callbacks[$step] = $callback;
    }

    public static function reset(): void
    {
        self::$log = [];
        self::$failOn = [];
        self::$callbacks = [];
    }
}
