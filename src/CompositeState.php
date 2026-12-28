<?php

namespace Bjuppa\EloquentStateMachine;

use Bjuppa\EloquentStateMachine\Support\HasDefaultSubState;
use Bjuppa\EloquentStateMachine\Support\State;
use Bjuppa\EloquentStateMachine\Support\SubState;

/**
 * Extend this class do describe a state containing substates.
 */
abstract class CompositeState extends SubState
{
    use HasDefaultSubState;

    /**
     * @var class-string<State>
     */
    public static string $superStateClass;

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

    public function entry(StateEvent $event): void
    {
        //
    }

    public function exit(StateEvent $event): void
    {
        //
    }
}
