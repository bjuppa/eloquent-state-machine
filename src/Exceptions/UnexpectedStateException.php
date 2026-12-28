<?php

namespace Bjuppa\EloquentStateMachine\Exceptions;

use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Support\State;
use LogicException;

class UnexpectedStateException extends LogicException
{
    public string $expected;

    public string $actual;

    public ?StateEvent $event;

    /**
     * @param  State|class-string<State>  $expected
     * @param  State|class-string<State>  $actual
     */
    public function __construct(State|string $expected, State|string $actual, ?StateEvent $event = null)
    {
        $this->expected = is_string($expected) ? $expected : get_class($expected);
        $this->actual = is_string($actual) ? $actual : get_class($actual);
        $this->event = $event;

        $message = implode(' ', [
            $this->event
                ? get_class($this->event->getModel()).' ['.$this->event->getModel()->getKey().']'
                : 'Model',
            'is in state',
            $this->actual,
            'and not expected state',
            $this->expected,
        ]);

        parent::__construct($message);
    }
}
