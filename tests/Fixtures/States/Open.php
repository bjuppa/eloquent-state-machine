<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\CompositeState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Reset;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Illuminate\Database\Eloquent\Model;

class Open extends CompositeState
{
    use Traced;

    public static string $superStateClass = OrderStateMachine::class;

    /**
     * @var Order
     */
    protected Model $model;

    public static string $defaultStateClass = Pending::class;

    protected function handle(StateEvent $event): ?SimpleState
    {
        if ($event instanceof Reset) {
            return $this->transitionToState($event, Pending::class);
        }

        return null;
    }
}
