<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Stray;

use Bjuppa\EloquentStateMachine\RootState;

/**
 * A separate state machine, sharing no states with the order state machine.
 */
class StrayMachine extends RootState
{
    public static string $defaultStateClass = Stray::class;
}
