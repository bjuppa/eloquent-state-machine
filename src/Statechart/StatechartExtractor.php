<?php

namespace Bjuppa\EloquentStateMachine\Statechart;

use Bjuppa\EloquentStateMachine\FinalState;
use Bjuppa\EloquentStateMachine\RootState;
use Bjuppa\EloquentStateMachine\Support\State;
use InvalidArgumentException;

/**
 * Finds the states and transitions that can be reached from a root state, by reading the code.
 */
final class StatechartExtractor
{
    public function extract(string $root): Statechart
    {
        if (! is_a($root, RootState::class, true)) {
            throw new InvalidArgumentException($root.' is not a '.RootState::class);
        }

        $states = $initials = $transitions = $internals = $warnings = [];
        $queue = [$root];

        while ($state = array_shift($queue)) {
            if (array_key_exists($state, $states)) {
                continue;
            }

            $superState = $states[$state] = HandlerReader::stateProperty($state, 'superStateClass');

            if ($superState) {
                $queue[] = $superState;
            }

            // Final states never handle events.
            if (is_a($state, FinalState::class, true)) {
                continue;
            }

            $handled = HandlerReader::read($state, 'handle');
            $internal = HandlerReader::read($state, 'handleInternal');
            $entry = HandlerReader::read($state, 'defaultEntry');

            array_push($transitions, ...$handled->transitions);
            array_push($internals, ...$internal->transitions);
            array_push($warnings, ...$handled->warnings, ...$internal->warnings, ...$entry->warnings);
            array_push($initials, ...$entry->transitions);

            /** @var list<class-string<State>> $targets */
            $targets = array_column([...$entry->transitions, ...$handled->transitions], 'to');
            array_push($queue, ...$targets);
        }

        return new Statechart($root, $states, $initials, $transitions, $internals, $warnings);
    }
}
