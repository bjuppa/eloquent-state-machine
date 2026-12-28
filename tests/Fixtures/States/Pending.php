<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Started;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Illuminate\Database\Eloquent\Model;

class Pending extends SimpleState
{
    use StoresCurrentState;

    public static string $superStateClass = Open::class;

    /**
     * @var Order
     */
    protected Model $model;

    protected function handle(StateEvent $event): ?SimpleState
    {
        if ($event instanceof Started && $this->model->approved) {
            return $this->transitionToState($event, Processing::class);
        }

        return null;
    }
}
