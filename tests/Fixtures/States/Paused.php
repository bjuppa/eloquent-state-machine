<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Progressed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Restarted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Resumed;

class Paused extends SimpleState
{
    use Traced;

    public static string $superStateClass = Processing::class;

    protected function handleInternal(StateEvent $event): bool
    {
        // Swallow progress while paused, so it never reaches Processing.
        return $event instanceof Progressed;
    }

    protected function handle(StateEvent $event): ?SimpleState
    {
        if ($event instanceof Resumed) {
            return $this->transitionToState($event, Working::class);
        }

        if ($event instanceof Restarted) {
            return $this->transitionToState($event, Working::class, Open::class);
        }

        return null;
    }
}
