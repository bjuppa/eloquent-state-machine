<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

/**
 * Entry and exit actions that record themselves in the trace.
 */
trait Traced
{
    public function entry(StateEvent $event): void
    {
        Trace::record('entry '.class_basename($this));
    }

    public function exit(StateEvent $event): void
    {
        Trace::record('exit '.class_basename($this));
    }
}
