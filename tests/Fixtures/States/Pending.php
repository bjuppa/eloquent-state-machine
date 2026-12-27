<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Started;

class Pending extends SimpleState
{
    use Traced;

    public static string $superStateClass = Open::class;

    protected function handle(StateEvent $event): ?SimpleState
    {
        if ($event instanceof Started && $this->model->approved) {
            return $this->transitionToState($event, Processing::class);
        }

        return null;
    }
}
