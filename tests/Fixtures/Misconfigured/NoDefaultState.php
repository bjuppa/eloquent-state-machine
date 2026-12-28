<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured;

use Bjuppa\EloquentStateMachine\CompositeState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\OrderStateMachine;

class NoDefaultState extends CompositeState
{
    public static string $superStateClass = OrderStateMachine::class;
}
