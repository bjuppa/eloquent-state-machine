<?php

namespace Bjuppa\EloquentStateMachine\Support;

use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;

trait CanBeActiveState
{
    public function dispatch(StateEvent $event): SimpleState
    {
        $event->dispatchedTo = $this;

        if ($this->dispatchInternal($event)) {
            return $this;
        }

        return $this->dispatchLocal($event);
    }
}
