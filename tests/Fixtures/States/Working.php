<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Corrupted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Finished;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Paused as PausedEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Restarted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Transitioned;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Illuminate\Database\Eloquent\Model;

class Working extends SimpleState
{
    use StoresCurrentState;

    public static string $superStateClass = Processing::class;

    /**
     * @var Order
     */
    protected Model $model;

    protected function handleInternal(StateEvent $event): bool
    {
        if ($event instanceof Corrupted) {
            // Change the stored state behind the model's back, which the state machine must detect.
            Order::query()->whereKey($this->model->getKey())->update(['state' => 'Paused']);

            return true;
        }

        return false;
    }

    protected function handle(StateEvent $event): ?SimpleState
    {
        if ($event instanceof PausedEvent) {
            return $this->transitionToState($event, Paused::class);
        }

        if ($event instanceof Restarted) {
            return $this->transitionToSelf($event);
        }

        if ($event instanceof Finished) {
            return $this->transitionToState($event, Completed::class);
        }

        if ($event instanceof Transitioned) {
            return $this->transitionToState($event, $event->to, $event->via);
        }

        return null;
    }
}
