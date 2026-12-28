<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Events;

use Bjuppa\EloquentStateMachine\Support\State;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;

/**
 * Asks the Working state to transition to any target, optionally via a superstate.
 */
class Transitioned extends OrderEvent
{
    /**
     * @param  class-string<State>  $to
     * @param  class-string<State>|null  $via
     */
    public function __construct(Order $order, public string $to, public ?string $via = null)
    {
        parent::__construct($order);
    }
}
