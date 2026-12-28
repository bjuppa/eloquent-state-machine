<?php

namespace Bjuppa\EloquentStateMachine\Support;

use Bjuppa\EloquentStateMachine\CompositeState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use DomainException;

trait HasDefaultSubState
{
    /**
     * Classname of the substate to transition to if entering this composite state without a specific target substate.
     *
     * Needed only when there is some transition ending in this composite state.
     *
     * Can be either
     *
     * @see SimpleState
     * or
     * @see CompositeState
     *
     * @var class-string<State>
     */
    public static string $defaultStateClass;

    /**
     * Perform default entry into this composite state.
     *
     * Override to run custom logic when entering this composite state without a specific target substate.
     *
     * Call $this->transitionToState() to transition into a substate and return the target state.
     *
     * @return SimpleState The target state, a substate of this composite state
     *
     * @throws \Throwable
     */
    public function defaultEntry(StateEvent $event): SimpleState
    {
        if (! isset(static::$defaultStateClass)) {
            throw new DomainException(get_class($this).'::$defaultStateClass must be specified to handle default entry into the composite state');
        }
        if (! is_a(static::$defaultStateClass, State::class, true)) {
            throw new DomainException(
                get_class($this).'::$defaultStateClass ('.static::$defaultStateClass.') must be a '.State::class
            );
        }

        return $this->transitionToState($event, static::$defaultStateClass);
    }
}
