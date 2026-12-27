<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Events;

use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

/**
 * Base for the order's events: records its actions and deferred side effect in the trace.
 */
abstract class OrderEvent extends StateEvent
{
    public function __construct(Order $order)
    {
        parent::__construct($order);
    }

    protected function actions(): void
    {
        Trace::record('actions ' . class_basename($this));

        $this->deferSideEffect(fn () => Trace::record('side effect ' . class_basename($this)));
    }
}
