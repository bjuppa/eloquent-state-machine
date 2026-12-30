<?php

namespace Bjuppa\EloquentStateMachine\Statechart;

use Bjuppa\EloquentStateMachine\FinalState;
use Bjuppa\EloquentStateMachine\Support\State;

/**
 * Describes a statechart in Markdown text, as a list of states and a table of transitions.
 *
 * Unlike a diagram, it can be read in full by a screen reader.
 */
final class TableFormatter
{
    public function format(Statechart $chart): string
    {
        $lines = [
            ...$this->states($chart, null, 0),
            '',
            '| From | Event | Guard | To |',
            '| --- | --- | --- | --- |',
        ];

        foreach ($chart->initials as $initial) {
            $lines[] = $this->row($chart, $initial, '*default entry*');
        }

        foreach ([...$chart->transitions, ...$chart->internals] as $transition) {
            $lines[] = $this->row($chart, $transition, '*any event*');
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  class-string<State>|null  $superState
     * @return list<string>
     */
    private function states(Statechart $chart, ?string $superState, int $depth): array
    {
        $lines = [];

        foreach ($chart->substates($superState) as $state) {
            $lines[] = str_repeat('    ', $depth).'- '.$chart->name($state).(is_a($state, FinalState::class, true) ? ' (final)' : '');
            array_push($lines, ...$this->states($chart, $state, $depth + 1));
        }

        return $lines;
    }

    private function row(Statechart $chart, ChartTransition $transition, string $anyEvent): string
    {
        $to = $transition->to ? $chart->name($transition->to) : '*internal*';

        return '| '.implode(' | ', [
            $chart->name($transition->from),
            $transition->event ? class_basename($transition->event) : $anyEvent,
            $transition->guards ? '`'.str_replace('|', '\|', $transition->guard()).'`' : '',
            $to.($transition->via ? ' (via '.$chart->name($transition->via).')' : ''),
        ]).' |';
    }
}
