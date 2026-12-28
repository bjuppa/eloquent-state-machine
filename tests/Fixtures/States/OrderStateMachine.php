<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\RootState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Cancelled as CancelledEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Illuminate\Database\Eloquent\Model;

class OrderStateMachine extends RootState
{
    public static string $defaultStateClass = Open::class;

    /**
     * @var Order
     */
    protected Model $model;

    protected function handleInternal(StateEvent $event): bool
    {
        if ($event instanceof Noted) {
            $this->model->update(['notes' => $this->model->notes + 1]);

            return true;
        }

        return false;
    }

    protected function handle(StateEvent $event): ?SimpleState
    {
        if ($event instanceof CancelledEvent) {
            return $this->transitionToState($event, Cancelled::class);
        }

        return null;
    }
}
