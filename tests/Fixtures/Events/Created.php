<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Events;

use Bjuppa\EloquentStateMachine\ModelCreatedStateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\OrderStateMachine;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

class Created extends ModelCreatedStateEvent
{
    protected string $rootStateClass = OrderStateMachine::class;

    public function __construct(Order $order)
    {
        parent::__construct($order);
    }

    protected function actions(): void
    {
        Trace::record('actions Created');

        $this->deferSideEffect(fn () => Trace::record('side effect Created'));
    }
}
