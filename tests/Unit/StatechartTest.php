<?php

use Bjuppa\EloquentStateMachine\FinalState;
use Bjuppa\EloquentStateMachine\RootState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\Statechart\ChartTransition;
use Bjuppa\EloquentStateMachine\Statechart\MermaidFormatter;
use Bjuppa\EloquentStateMachine\Statechart\Statechart;
use Bjuppa\EloquentStateMachine\Statechart\StatechartExtractor;
use Bjuppa\EloquentStateMachine\Statechart\TableFormatter;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Cancelled as CancelledEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Cancelled;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Completed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Open;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\OrderStateMachine;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Paused;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Pending;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Processing;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Working;

/** A state machine where every handler has something that can't be read. This code is only read, never run. */
class UnreadableRoot extends RootState
{
    public static string $defaultStateClass = UnreadableEnd::class;

    protected function handle(StateEvent $event): ?SimpleState
    {
        return $this->model->first($event);
    }

    protected function handleInternal(StateEvent $event): bool
    {
        while (true) {
            return true;
        }
    }

    public function defaultEntry(StateEvent $event): SimpleState
    {
        if ($this->a) {
            return $this->model->second($event);
        }

        return parent::defaultEntry($event);
    }
}

class UnreadableEnd extends FinalState
{
    public static string $superStateClass = UnreadableRoot::class;

    protected function handle(StateEvent $event): ?SimpleState
    {
        return $this->transitionToState($event, Completed::class);
    }
}

function chart(array $states, array $initials = [], array $transitions = [], array $internals = []): Statechart
{
    return new Statechart(OrderStateMachine::class, $states, $initials, $transitions, $internals, []);
}

describe('extracting', function () {
    it('finds all states that can be reached from the root, with their superstates', function () {
        expect((new StatechartExtractor)->extract(OrderStateMachine::class)->states)->toBe([
            OrderStateMachine::class => null,
            Open::class => OrderStateMachine::class,
            Cancelled::class => OrderStateMachine::class,
            Pending::class => Open::class,
            FinalState::class => null,
            Processing::class => Open::class,
            Working::class => Processing::class,
            Paused::class => Processing::class,
            Completed::class => OrderStateMachine::class,
        ]);
    });

    it('collects warnings from all handlers, and does not read final states', function () {
        $chart = (new StatechartExtractor)->extract(UnreadableRoot::class);

        expect($chart->warnings)->toHaveCount(3)
            ->and($chart->warnings[0])->toStartWith('UnreadableRoot::handle()')
            ->and($chart->warnings[1])->toStartWith('UnreadableRoot::handleInternal()')
            ->and($chart->warnings[2])->toStartWith('UnreadableRoot::defaultEntry()')
            ->and($chart->transitions)->toBe([])
            ->and(array_keys($chart->states))->toBe([UnreadableRoot::class, UnreadableEnd::class]);
    });

    it('requires a root state', function () {
        (new StatechartExtractor)->extract(Open::class);
    })->throws(InvalidArgumentException::class, Open::class.' is not a '.RootState::class);
});

describe('formatting', function () {
    it('draws a Mermaid diagram', function () {
        expect((new MermaidFormatter)->format((new StatechartExtractor)->extract(OrderStateMachine::class)))->toBe(<<<'MERMAID'
        stateDiagram-v2
            accTitle: OrderStateMachine statechart
            accDescr: 9 states and 10 transitions
            [*] --> OrderStateMachine
            state "OrderStateMachine" as OrderStateMachine {
                state "Open" as Open {
                    state "Pending" as Pending
                    state "Processing" as Processing {
                        state "Working" as Working
                        Working: Corrupted
                        state "Paused" as Paused
                        Paused: Progressed
                        [*] --> Working
                    }
                    [*] --> Pending
                }
                state "Cancelled" as Cancelled
                state "Completed" as Completed
                [*] --> Open
            }
            OrderStateMachine --> Cancelled: Cancelled
            Open --> Pending: Reset
            Cancelled --> [*]: Purged
            Pending --> Processing: Started [approved]
            Processing --> Processing: Rewound (without exit)
            Working --> Paused: Paused
            Working --> Working: Restarted
            Working --> Completed: Finished
            Paused --> Working: Resumed
            Paused --> Working: Restarted (via Open)
            note right of OrderStateMachine
                Noted
            end note
            note right of Processing
                Progressed
            end note

        MERMAID);
    });

    it('describes the statechart in Markdown text', function () {
        expect((new TableFormatter)->format((new StatechartExtractor)->extract(OrderStateMachine::class)))->toBe(<<<'MARKDOWN'
        - OrderStateMachine
            - Open
                - Pending
                - Processing
                    - Working
                    - Paused
            - Cancelled
            - Completed
        - FinalState (final)

        | From | Event | Guard | To |
        | --- | --- | --- | --- |
        | OrderStateMachine | *default entry* |  | Open |
        | Open | *default entry* |  | Pending |
        | Processing | *default entry* |  | Working |
        | OrderStateMachine | Cancelled |  | Cancelled |
        | Open | Reset |  | Pending |
        | Cancelled | Purged |  | FinalState |
        | Pending | Started | `$this->model->approved` | Processing |
        | Processing | Rewound |  | Processing (without exit) |
        | Working | Paused |  | Paused |
        | Working | Restarted |  | Working |
        | Working | Finished |  | Completed |
        | Paused | Resumed |  | Working |
        | Paused | Restarted |  | Working (via Open) |
        | OrderStateMachine | Noted |  | *internal* |
        | Processing | Progressed |  | *internal* |
        | Working | Corrupted |  | *internal* |
        | Paused | Progressed |  | *internal* |

        MARKDOWN);
    });

    it('formats guards, any event, and final states with a superstate', function () {
        $chart = chart(
            [OrderStateMachine::class => null, Open::class => OrderStateMachine::class, UnreadableEnd::class => OrderStateMachine::class],
            [new ChartTransition(OrderStateMachine::class, Open::class, null, ['$a'])],
            [new ChartTransition(Open::class, UnreadableEnd::class, null, ['$a < 1 || A::B', "'#;'"])],
            [
                new ChartTransition(OrderStateMachine::class, null, null, ['$b']),
                new ChartTransition(OrderStateMachine::class, null, Noted::class),
            ]
        );

        expect((new MermaidFormatter)->format($chart))
            ->toContain("[*] --> Open: [\$a]\n")
            ->toContain('state "UnreadableEnd" as UnreadableEnd'."\n")
            ->toContain('Open --> UnreadableEnd: any event [$a #60; 1 || A#58;#58;B && \'#35;#59;\']'."\n")
            ->toContain("    note right of OrderStateMachine\n        any event [\$b]\n        Noted\n    end note\n")
            ->and((new TableFormatter)->format($chart))
            ->toContain("    - UnreadableEnd (final)\n")
            ->toContain('| Open | *any event* | `$a < 1 \|\| A::B && \'#;\'` | UnreadableEnd |'."\n");
    });

    it('tells which states are exited when that is not clear from the source and target', function (string $to, ?string $via, string $note) {
        $transition = new ChartTransition(Processing::class, $to, Noted::class, [], $via);
        $chart = chart(
            [OrderStateMachine::class => null, Open::class => OrderStateMachine::class, Processing::class => Open::class, Pending::class => Open::class],
            transitions: [$transition]
        );

        expect((new MermaidFormatter)->format($chart))->toContain('Processing --> '.class_basename($to).': Noted'.$note."\n")
            ->and((new TableFormatter)->format($chart))->toContain('| '.class_basename($to).$note." |\n");
    })->with([
        'to itself through its superstate' => [Processing::class, Open::class, ''],
        'to itself through a higher superstate' => [Processing::class, OrderStateMachine::class, ' (via OrderStateMachine)'],
        'to itself while staying entered' => [Processing::class, null, ' (without exit)'],
        'to another state' => [Pending::class, null, ''],
        'to another state through the superstate' => [Pending::class, Open::class, ' (via Open)'],
    ]);

    it('shortens guards in the diagram only', function () {
        $chart = chart([OrderStateMachine::class => null, Open::class => OrderStateMachine::class], transitions: [
            new ChartTransition(OrderStateMachine::class, Open::class, Noted::class, ['$this->model->isOpen()', '$this->allows($event->user)']),
        ]);

        expect((new MermaidFormatter)->format($chart))->toContain("Noted [isOpen() && allows(\$event->user)]\n")
            ->and((new TableFormatter)->format($chart))->toContain('`$this->model->isOpen() && $this->allows($event->user)`');
    });

    it('uses full names for states with the same short name', function () {
        // Any class will do as the namesake, since formatters only use its name.
        $chart = chart([OrderStateMachine::class => null, Cancelled::class => OrderStateMachine::class, CancelledEvent::class => OrderStateMachine::class]);

        expect((new MermaidFormatter)->format($chart))
            ->toContain('state "'.Cancelled::class.'" as Bjuppa_EloquentStateMachine_Tests_Fixtures_States_Cancelled'."\n")
            ->toContain('state "'.CancelledEvent::class.'" as Bjuppa_EloquentStateMachine_Tests_Fixtures_Events_Cancelled'."\n")
            ->toContain('state "OrderStateMachine" as OrderStateMachine {');
    });

    it('avoids Mermaid keywords as state ids', function (string $keyword) {
        $chart = chart([OrderStateMachine::class => null, $keyword => OrderStateMachine::class]);

        expect((new MermaidFormatter)->format($chart))->toContain('state "'.$keyword.'" as '.$keyword."_\n");
    })->with(['ClassDef', 'Click', 'Default', 'Href', 'Note', 'Scale', 'State', 'Style']);
});
