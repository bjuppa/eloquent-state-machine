<?php

namespace Bjuppa\EloquentStateMachine;

use Bjuppa\EloquentStateMachine\Support\HasDefaultSubState;
use Bjuppa\EloquentStateMachine\Support\State;

/**
 * Extend this class to describe the root state at the top level of the state machine.
 */
abstract class RootState extends State
{
    use HasDefaultSubState;

    /**
     * @var class-string<State>
     */
    public static string $defaultStateClass;

    protected function handleInternal(StateEvent $event): bool
    {
        //
        return false;
    }

    protected function handle(StateEvent $event): ?SimpleState
    {
        //
        return null;
    }
}
