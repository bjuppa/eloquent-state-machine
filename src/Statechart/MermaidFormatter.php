<?php

namespace Bjuppa\EloquentStateMachine\Statechart;

use Bjuppa\EloquentStateMachine\Support\State;

/**
 * @see https://mermaid.js.org/syntax/stateDiagram.html
 */
final class MermaidFormatter
{
    public function format(Statechart $chart): string
    {
        $lines = [
            'stateDiagram-v2',
            '    accTitle: '.$chart->name($chart->root).' statechart',
            '    accDescr: '.count($chart->states).' states and '.count($chart->transitions).' transitions',
            '    [*] --> '.$this->id($chart, $chart->root),
        ];

        foreach ($chart->substates(null) as $state) {
            array_push($lines, ...$this->state($chart, $state));
        }

        foreach ($chart->transitions as $transition) {
            $lines[] = $this->arrow($chart, $this->id($chart, $transition->from), $transition, 'any event');
        }

        // Mermaid can't show text inside a composite state, so its internal events are in a note.
        foreach (array_keys($chart->states) as $state) {
            if ($chart->substates($state) && $events = $this->internalEvents($chart, $state)) {
                $lines[] = '    note right of '.$this->id($chart, $state);
                array_push($lines, ...array_map(fn (string $event) => '        '.$event, $events));
                $lines[] = '    end note';
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  class-string<State>  $state
     * @return array<int, string>
     */
    private function state(Statechart $chart, string $state): array
    {
        if ($chart->isEnd($state)) {
            return [];
        }

        $id = $this->id($chart, $state);
        $declaration = '    state "'.$chart->name($state).'" as '.$id;

        if (! $chart->substates($state)) {
            return [
                $declaration,
                ...array_map(fn (string $event) => '    '.$id.': '.$event, $this->internalEvents($chart, $state)),
            ];
        }

        $lines = [];

        foreach ($chart->substates($state) as $substate) {
            array_push($lines, ...$this->state($chart, $substate));
        }

        // Mermaid places a state where it is first mentioned, so these come after the substates.
        foreach ($chart->initials as $initial) {
            if ($initial->from === $state) {
                $lines[] = $this->arrow($chart, '[*]', $initial, '');
            }
        }

        return [$declaration.' {', ...array_map(fn (string $line) => '    '.$line, $lines), '    }'];
    }

    private function arrow(Statechart $chart, string $from, ChartTransition $transition, string $anyEvent): string
    {
        $label = $this->label($transition, $anyEvent).$chart->pathNote($transition);

        // @pest-mutate-ignore: RemoveStringCast
        return '    '.$from.' --> '.$this->id($chart, (string) $transition->to).($label === '' ? '' : ': '.$label);
    }

    /**
     * @param  class-string<State>  $state
     * @return array<int, string>
     */
    private function internalEvents(Statechart $chart, string $state): array
    {
        $internals = array_filter($chart->internals, fn (ChartTransition $internal) => $internal->from === $state);

        return array_map(fn (ChartTransition $internal) => $this->label($internal, 'any event'), $internals);
    }

    private function label(ChartTransition $transition, string $anyEvent): string
    {
        $event = $transition->event ? class_basename($transition->event) : $anyEvent;
        // Space is limited in a diagram, and guards are mostly about the model.
        $guard = str_replace(['$this->model->', '$this->'], '', $transition->guard());
        // Characters with a meaning to Mermaid, or to HTML, are written as entity codes.
        $guard = preg_replace_callback('/[#;:<]/', fn (array $match) => '#'.ord($match[0]).';', $guard);

        return trim($event.($guard ? ' ['.$guard.']' : ''));
    }

    private function id(Statechart $chart, string $state): string
    {
        /** @var class-string<State> $state */
        if ($chart->isEnd($state)) {
            return '[*]';
        }

        $id = str_replace('\\', '_', $chart->name($state));

        // Keywords, in any case, that Mermaid doesn't accept as the id of a state.
        $isReserved = preg_match('/^(classdef|click|default|href|note|scale|state|style)$/i', $id);

        return $isReserved ? $id.'_' : $id;
    }
}
