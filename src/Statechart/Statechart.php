<?php

namespace Bjuppa\EloquentStateMachine\Statechart;

use Bjuppa\EloquentStateMachine\FinalState;
use Bjuppa\EloquentStateMachine\Support\State;

/**
 * The states and transitions of a state machine, independent of output format.
 */
final readonly class Statechart
{
    /**
     * @param  class-string<State>  $root
     * @param  array<class-string<State>, class-string<State>|null>  $states  Superstates, keyed by state.
     * @param  list<ChartTransition>  $initials  Default entries into composite states and the root state.
     * @param  list<ChartTransition>  $transitions
     * @param  list<ChartTransition>  $internals  Events handled without leaving the current state.
     * @param  list<string>  $warnings  What could not be read from the code, so is missing from the chart.
     */
    public function __construct(
        public string $root,
        public array $states,
        public array $initials,
        public array $transitions,
        public array $internals,
        public array $warnings,
    ) {
        //
    }

    /**
     * @param  class-string<State>|null  $state  Null for the states without a superstate.
     * @return list<class-string<State>>
     */
    public function substates(?string $state): array
    {
        return array_keys($this->states, $state);
    }

    /**
     * Is this a final state outside of the state hierarchy?
     *
     * @param  class-string<State>  $state
     */
    public function isEnd(string $state): bool
    {
        return is_a($state, FinalState::class, true) && $this->states[$state] === null;
    }

    /**
     * What to add to a transition when its source and target don't tell which states are exited.
     */
    public function pathNote(ChartTransition $transition): string
    {
        $isSelf = $transition->from === $transition->to;

        // Exiting and entering again is what an arrow from a state to itself means.
        if ($isSelf && $transition->via === $this->states[$transition->from]) {
            return '';
        }

        if ($transition->via) {
            return ' (via '.$this->name($transition->via).')';
        }

        return $isSelf ? ' (without exit)' : '';
    }

    /**
     * The short name of a state, or its full name if another state has the same short name.
     *
     * @param  class-string<State>  $state
     */
    public function name(string $state): string
    {
        $namesakes = array_filter(
            array_keys($this->states),
            fn (string $other) => class_basename($other) === class_basename($state)
        );

        return count($namesakes) > 1 ? $state : class_basename($state);
    }
}
