<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\SimpleState;

class Completed extends SimpleState
{
    use Traced;

    public static string $superStateClass = OrderStateMachine::class;
}
