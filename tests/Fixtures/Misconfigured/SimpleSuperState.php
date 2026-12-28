<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured;

use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Pending;

class SimpleSuperState extends SimpleState
{
    public static string $superStateClass = Pending::class;
}
