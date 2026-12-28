<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\CompositeState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Progressed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Rewound;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Illuminate\Database\Eloquent\Model;

class Processing extends CompositeState
{
    use Traced;

    public static string $superStateClass = Open::class;

    /**
     * @var Order
     */
    protected Model $model;

    public static string $defaultStateClass = Working::class;

    protected function handleInternal(StateEvent $event): bool
    {
        if ($event instanceof Progressed) {
            $this->model->update(['progress' => $this->model->progress + 1]);

            return true;
        }

        return false;
    }

    protected function handle(StateEvent $event): ?SimpleState
    {
        if ($event instanceof Rewound) {
            // Start over from the default substate, without exiting Processing.
            return $this->transitionToState($event, Processing::class);
        }

        return null;
    }
}
