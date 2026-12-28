<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured;

use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;

class NonStateSuperState extends SimpleState
{
    public static string $superStateClass = Order::class; // @phpstan-ignore property.defaultValue
}
