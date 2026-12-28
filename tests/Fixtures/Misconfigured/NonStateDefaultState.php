<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured;

use Bjuppa\EloquentStateMachine\CompositeState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\OrderStateMachine;

class NonStateDefaultState extends CompositeState
{
    public static string $superStateClass = OrderStateMachine::class;

    public static string $defaultStateClass = Order::class; // @phpstan-ignore property.defaultValue
}
