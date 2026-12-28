<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\FinalState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Purged;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;
use Illuminate\Database\Eloquent\Model;

class Cancelled extends SimpleState
{
    use StoresCurrentState;

    public static string $superStateClass = OrderStateMachine::class;

    /**
     * @var Order
     */
    protected Model $model;

    protected function handle(StateEvent $event): ?SimpleState
    {
        if ($event instanceof Purged) {
            $this->model->delete();
            $event->deferSideEffect(fn () => Trace::record('side effect from Cancelled'));

            return new FinalState($this->model);
        }

        return null;
    }
}
