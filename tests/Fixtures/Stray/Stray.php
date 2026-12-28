<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Stray;

use Bjuppa\EloquentStateMachine\SimpleState;

class Stray extends SimpleState
{
    public static string $superStateClass = StrayMachine::class;
}
