<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

/**
 * Entry and exit actions that record themselves in the trace.
 *
 * Entering a simple state also stores it as the order's current state.
 */
trait Traced
{
    public function entry(StateEvent $event): void
    {
        if ($this instanceof SimpleState) {
            $this->model->state = class_basename($this);
            $this->model->save();
        }

        Trace::record('entry ' . class_basename($this));
    }

    public function exit(StateEvent $event): void
    {
        Trace::record('exit ' . class_basename($this));
    }
}
