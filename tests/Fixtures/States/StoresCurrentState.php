<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

/**
 * For simple states: entering stores the state as the order's current state, before recording it.
 */
trait StoresCurrentState
{
    use Traced;

    public function entry(StateEvent $event): void
    {
        $this->model->state = class_basename($this);
        $this->model->save();

        Trace::record('entry '.class_basename($this));
    }
}
