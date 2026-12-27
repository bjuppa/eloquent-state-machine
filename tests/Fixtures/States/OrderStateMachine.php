<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\RootState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Cancelled as CancelledEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;

class OrderStateMachine extends RootState
{
    public static string $defaultStateClass = Open::class;

    protected function handleInternal(StateEvent $event): bool
    {
        if ($event instanceof Noted) {
            $this->model->increment('notes');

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
