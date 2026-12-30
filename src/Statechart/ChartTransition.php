<?php

namespace Bjuppa\EloquentStateMachine\Statechart;

use Bjuppa\EloquentStateMachine\Support\State;

/**
 * One way a state handles an event.
 */
final readonly class ChartTransition
{
    /**
     * @param  class-string<State>  $from  The state declaring the handler.
     * @param  class-string<State>|null  $to  The target, or null if the event is handled internally.
     * @param  class-string|null  $event  Null if the handler doesn't check the type of the event.
     * @param  list<string>  $guards  PHP expressions that must all be true.
     * @param  class-string<State>|null  $via  The superstate to exit up to, when specified.
     */
    public function __construct(
        public string $from,
        public ?string $to,
        public ?string $event = null,
        public array $guards = [],
        public ?string $via = null,
    ) {
        //
    }

    public function guard(): string
    {
        return implode(' && ', $this->guards);
    }
}
