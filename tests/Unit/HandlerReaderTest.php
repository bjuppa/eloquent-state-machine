<?php

use Bjuppa\EloquentStateMachine\CompositeState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\Statechart\ChartTransition;
use Bjuppa\EloquentStateMachine\Statechart\HandlerReader;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\OrderEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Paused as PausedEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Reset;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Resumed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured\NoDefaultState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured\NonStateDefaultState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Cancelled;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Completed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Open;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Paused;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Pending;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Processing;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Working;

/**
 * Handlers inherited by, or used in, the state below. This code is only read, never run.
 */
abstract class ReadableParentState extends SimpleState
{
    public static string $superStateClass = Processing::class;

    public static string $target = Paused::class;

    protected function inherited(StateEvent $received)
    {
        if ($received instanceof PausedEvent) {
            return $this->transitionToState($received, self::class);
        }

        return $this->transitionToState($received, static::class);
    }

    abstract protected function notImplemented(StateEvent $event);
}

trait ReadableHandler
{
    protected function original(StateEvent $event)
    {
        return $this->transitionToState($event, Paused::class);
    }
}

abstract class ReadableState extends ReadableParentState
{
    use ReadableHandler {
        original as aliased;
    }

    public static string $target = Working::class;

    protected function guards(StateEvent $event)
    {
        if ($event instanceof PausedEvent && $this->a && $this->b) {
            if ($this->c === true) {
                return $this->transitionToState($event, Paused::class);
            }
        }
    }

    protected function branches(StateEvent $event)
    {
        if ($event instanceof PausedEvent) {
            return $this->transitionToState($event, Paused::class);
        } elseif ($event instanceof Resumed) {
            return $this->transitionToState($event, Working::class);
        } else {
            return $this->transitionToState($event, Pending::class);
        }
    }

    protected function guardedBranches(StateEvent $event)
    {
        if (! $event instanceof PausedEvent) {
            return null;
        }

        if ($this->a) {
            $this->log();
        } elseif ($this->b) {
            return $this->transitionToState($event, Paused::class);
        } else {
            throw new LogicException;
        }

        return $this->transitionToState($event, Working::class);
    }

    protected function afterNonExitingBranch(StateEvent $event)
    {
        if ($this->a) {
            $this->log();
        }

        if ($this->b) {
        }

        if (! $this->c) {
            return;
        }

        return $this->transitionToState($event, Working::class);
    }

    protected function eitherEvent(StateEvent $event)
    {
        if ($event instanceof PausedEvent || $event instanceof Resumed || $event instanceof PausedEvent) {
            return $this->transitionToState($event, Working::class);
        }
    }

    protected function eventOrGuard(StateEvent $event)
    {
        if ($this->a || $event instanceof PausedEvent) {
            return $this->transitionToState($event, Working::class);
        }
    }

    protected function eitherGuard(StateEvent $event)
    {
        if ($event instanceof PausedEvent && ($this->a || $this->b)) {
            return $this->transitionToState($event, Working::class);
        }
    }

    protected function wordOperators(StateEvent $event)
    {
        if ($event instanceof PausedEvent and $this->a and ($this->b or $this->c)) {
            return $this->transitionToState($event, Paused::class);
        }

        if ($event instanceof PausedEvent or $event instanceof Resumed) {
            return $this->transitionToState($event, Working::class);
        }
    }

    protected function sameEventTwice(StateEvent $event)
    {
        if ($event instanceof PausedEvent && $this->a) {
            return $this->transitionToState($event, Paused::class);
        }

        if ($event instanceof PausedEvent) {
            return $this->transitionToState($event, Working::class);
        }
    }

    protected function eventParentClass(StateEvent $event)
    {
        if ($event instanceof PausedEvent) {
            return $this->transitionToState($event, Paused::class);
        }

        if ($event instanceof OrderEvent) {
            return $this->transitionToState($event, Working::class);
        }
    }

    protected function constants(StateEvent $event)
    {
        if (true && $this->a) {
            return $this->transitionToState($event, Paused::class);
        }

        if (false || $this->b || PHP_DEBUG) {
            return $this->transitionToState($event, Working::class);
        }

        if ($this->c && true) {
            return $this->transitionToState($event, Completed::class);
        }

        if (false) {
            return $this->transitionToState($event, Pending::class);
        }
    }

    protected function otherInstances(StateEvent $event)
    {
        if ($this->model instanceof Order && $event instanceof $this->class) {
            return $this->transitionToState($event, Paused::class);
        }
    }

    protected function matchTrue(StateEvent $event)
    {
        return match (true) {
            default => $this->transitionToState($event, Pending::class),
            $event instanceof PausedEvent, $event instanceof Noted => $this->transitionToState($event, Paused::class),
            $event instanceof Resumed && $this->a => $this->transitionToState($event, Working::class),
        };
    }

    protected function matchClass(StateEvent $event)
    {
        return match ($event::class) {
            PausedEvent::class => $this->transitionToState($event, Paused::class),
            $this->class => $this->transitionToState($event, Working::class),
            Resumed::NAME => $this->transitionToState($event, Pending::class),
            default => null,
        };
    }

    protected function matchValue(StateEvent $event)
    {
        return match ($this->size) {
            1 => $this->transitionToState($event, Paused::class),
            Order::class => $this->transitionToState($event, Working::class),
        };
    }

    protected function matchExpressions(StateEvent $event)
    {
        $this->run(match ($this->a.$this->b) {
            'ab' => $this->transitionToState($event, Paused::class),
        });

        return match (PHP_OS) {
            'Linux' => $this->transitionToState($event, Working::class),
        };
    }

    protected function matchOtherClass(StateEvent $event)
    {
        return match ($this->model::class) {
            Order::class => $this->transitionToState($event, Paused::class),
        };
    }

    protected function ternaries(StateEvent $event)
    {
        return $event instanceof PausedEvent
            ? $this->transitionToState($event, Paused::class)
            : ($this->a ? null : $this->transitionToState($event, Working::class));
    }

    protected function alternatives(StateEvent $event)
    {
        return ($this->aliased($event) ?: $this->transitionToSelf($event)) ?? $this->transitionToState($event, Working::class);
    }

    protected function returnedAlternatives(StateEvent $event)
    {
        return ($state ?? new Completed($this->model)) ?: new Cancelled($this->model);
    }

    protected function assigned(StateEvent $event)
    {
        $state = $this->a ? $this->transitionToState($event, Working::class) : null;

        return $state;
    }

    protected function assignedInCondition(StateEvent $event)
    {
        if ($this->a) {
            return null;
        } elseif ($state = $this->transitionToState($event, Working::class)) {
            return $state;
        }
    }

    protected function wrapped(StateEvent $event)
    {
        return tap($this->transitionToState($event, Working::class), $this->log(), [$this->transitionToState($event, Paused::class), 1]);
    }

    protected function targets(StateEvent $event)
    {
        $this->transitionToState($event, static::$target);
        $this->transitionToState($event, self::$target);
        $this->transitionToState($event, parent::$target);
        $this->transitionToState($event, via: Open::class, to: Pending::class);
        $this->transitionToState($event, Pending::class, null);
        self::transitionToState($event, Paused::class, Processing::class);
    }

    protected function unreadableTargets(StateEvent $event)
    {
        $this->transitionToState($event, $event->to);
        $this->transitionToState($event, Pending::class, $event->via);
        $this->transitionToState($event, Order::class);
        $this->transitionToState($event, Working::VERSION);
        $this->transitionToState($event, static::$missing);
        $this->transitionToState($event, $this->model::class);
        $this->transitionToState($event, $this->class::$target);
        $this->transitionToState($event, static::${$this->a});
        $this->transitionToState($event, Working::{$this->a});
        $this->transitionToState($event, PHP_OS);
        $this->transitionToState($event, [Paused::class]);
    }

    protected function otherCalls(StateEvent $event)
    {
        $transition = $this->transitionToState(...);
        $name = 'transitionToState';
        $this->$name($event, Paused::class);
        $this->model->transitionToState($event, Paused::class);
        $other->transitionToState($event, Paused::class);
        (clone $this->model)->transitionToState($event, Paused::class);
        $this->transitionToState($event);
        Order::transitionToState($event, Paused::class);
        $this->class::transitionToState($event, Paused::class);
        $this->missing($event);
        $this->original($this->model);
        $this->notImplemented($event);
        new Paused($this->model);
    }

    protected function finalStates(StateEvent $event)
    {
        if ($event instanceof PausedEvent) {
            return new Cancelled($this->model);
        }

        if ($this->a) {
            return new $this->class;
        }

        return new Order;
    }

    protected function follows(StateEvent $event)
    {
        if ($this->a) {
            return $this->helper(1, $event);
        }

        return parent::inherited($event);
    }

    private function helper(int $number, StateEvent $renamed)
    {
        if ($renamed instanceof PausedEvent && $event instanceof Resumed) {
            return $this->transitionToState($renamed, Paused::class);
        }

        return $this->follows($renamed);
    }

    protected function followsTwice(StateEvent $event)
    {
        return $this->aliased($event) ?? $this->aliased($event);
    }

    protected function checksHelper(StateEvent $event)
    {
        if ($this->isAllowed($event)) {
            return $this->transitionToState($event, Paused::class);
        }
    }

    protected function isAllowed(StateEvent $event)
    {
        foreach ([] as $item) {
            return false;
        }

        return $this->model->isAllowed($event);
    }

    protected function unreadableStatements(StateEvent $event)
    {
        foreach ([] as $item) {
            $this->$item($item);
        }

        switch ($event::class) {
            case PausedEvent::class:
                return $this->transitionToState($event, Paused::class);
        }

        while (true) {
            return null;
        }
    }

    protected function unreadableValues(StateEvent $event)
    {
        if ($this->a) {
            return $this->model->next($event);
        }

        $this->run(function () use ($event) {
            return $this->transitionToSelf($event);
        });

        $this->run(fn () => 1);

        return tap(null, fn () => $this->transitionToState($event, Paused::class));
    }

    protected function multilineGuard(StateEvent $event)
    {
        if ($this->any([
            'a',
            'b',
        ])) {
            return $this->transitionToState($event, Paused::class);
        }
    }

    #[ReturnTypeWillChange]
    protected function withoutParameters()
    {
        return $this->transitionToSelf($event);
    }
}

abstract class ReadableInternalState extends SimpleState
{
    protected function handleInternal(StateEvent $event): bool
    {
        if ($event instanceof PausedEvent) {
            $this->model->update();

            return true;
        }

        if ($this->unrelated($event)) {
            return false;
        }

        return ($event instanceof Resumed && $this->a or $this->isReset($event)) || $this->more($event);
    }

    private function unrelated(StateEvent $event): bool
    {
        return $this->b;
    }

    private function isReset(StateEvent $event): bool
    {
        return $event instanceof Reset;
    }

    private function more(StateEvent $event): bool
    {
        return $event instanceof Noted ? true : parent::handleInternal($event);
    }
}

abstract class ReadableCompositeState extends CompositeState
{
    public static string $defaultStateClass = Pending::class;

    public function defaultEntry(StateEvent $event): SimpleState
    {
        if ($this->a) {
            return $this->transitionToState($event, Completed::class);
        }

        return parent::defaultEntry($event);
    }
}

function describeTransition(ChartTransition $transition): string
{
    return implode(' ', array_filter([
        $transition->event ? class_basename($transition->event) : 'any',
        $transition->guards ? '['.implode('] [', $transition->guards).']' : null,
        $transition->to ? '> '.class_basename($transition->to) : null,
        $transition->via ? 'via '.class_basename($transition->via) : null,
    ]));
}

function readHandler(string $method, string $state = ReadableState::class): array
{
    $transitions = HandlerReader::read($state, $method)->transitions;

    foreach ($transitions as $transition) {
        expect(array_is_list($transition->guards))->toBeTrue();
    }

    return array_map(describeTransition(...), $transitions);
}

it('reads the events, guards and targets of transitions', function (string $method, array $expected) {
    expect(readHandler($method))->toBe($expected)
        ->and(HandlerReader::read(ReadableState::class, $method)->warnings)->toBe([]);
})->with([
    'nested guards' => ['guards', ['Paused [$this->a && $this->b] [$this->c === true] > Paused']],
    'if, elseif and else' => ['branches', ['Paused > Paused', 'Resumed > Working', 'any > Pending']],
    'early returns' => ['guardedBranches', [
        'Paused [!$this->a] [$this->b] > Paused',
        'Paused [!(!$this->a && $this->b)] [!(!$this->a && !$this->b)] > Working',
    ]],
    'branches that continue' => ['afterNonExitingBranch', ['any [$this->c] > Working']],
    'several events' => ['eitherEvent', ['Paused > Working', 'Resumed > Working']],
    'event or guard' => ['eventOrGuard', ['Paused > Working', 'any [$this->a] > Working']],
    'either guard' => ['eitherGuard', ['Paused [$this->a || $this->b] > Working']],
    'and, or' => ['wordOperators', [
        'Paused [$this->a && ($this->b || $this->c)] > Paused',
        'Paused [!($this->a && ($this->b || $this->c))] > Working',
        'Resumed > Working',
    ]],
    'same event with and without guard' => ['sameEventTwice', ['Paused [$this->a] > Paused', 'Paused [!$this->a] > Working']],
    'parent class of an earlier event' => ['eventParentClass', ['Paused > Paused', 'OrderEvent > Working']],
    'constants' => ['constants', ['any [$this->a] > Paused', 'any [!$this->a] [$this->b || PHP_DEBUG] > Working',
        'any [!$this->a] [!($this->b || PHP_DEBUG)] [$this->c] > Completed']],
    'instanceof on other things than the event' => ['otherInstances', [
        'any [$this->model instanceof Order && $event instanceof $this->class] > Paused',
    ]],
    'match (true)' => ['matchTrue', [
        'Paused > Paused', 'Noted > Paused', 'Resumed [$this->a] > Working', 'Resumed [!$this->a] > Pending', 'any > Pending',
    ]],
    'match on the event class' => ['matchClass', [
        'Paused > Paused',
        'any [$event::class === $this->class] > Working',
        'any [!($event::class === $this->class)] [$event::class === Resumed::NAME] > Pending',
    ]],
    'match on a value' => ['matchValue', [
        'any [$this->size === 1] > Paused',
        'any [!($this->size === 1)] [$this->size === Order::class] > Working',
    ]],
    'match on expressions' => ['matchExpressions', [
        "any [\$this->a . \$this->b === 'ab'] > Paused",
        "any [PHP_OS === 'Linux'] > Working",
    ]],
    'match on the class of something else' => ['matchOtherClass', ['any [$this->model::class === Order::class] > Paused']],
    'ternaries' => ['ternaries', ['Paused > Paused', 'any [!$this->a] > Working']],
    'alternatives' => ['alternatives', ['any > Paused', 'any > ReadableState via Processing', 'any > Working']],
    'returned alternatives' => ['returnedAlternatives', ['any > Completed', 'any > Cancelled']],
    'assignment' => ['assigned', ['any [$this->a] > Working']],
    'assignment in a condition' => ['assignedInCondition', ['any [!$this->a] > Working']],
    'arguments of other calls' => ['wrapped', ['any > Working', 'any > Paused']],
    'ways to name a state' => ['targets', [
        'any > Working', 'any > Working', 'any > Paused', 'any > Pending via Open', 'any > Pending', 'any > Paused via Processing',
    ]],
    'calls that are not transitions' => ['otherCalls', []],
    'other methods of the state' => ['follows', [
        'Paused [$this->a] [$event instanceof Resumed] > Paused',
        'Paused [!$this->a] > ReadableParentState',
        'any [!$this->a] > ReadableState',
    ]],
    'the same method twice' => ['followsTwice', ['any > Paused', 'any > Paused']],
    'helper in a guard' => ['checksHelper', ['any [$this->isAllowed($event)] > Paused']],
    'guard on several lines' => ['multilineGuard', ["any [\$this->any(['a', 'b'])] > Paused"]],
    'method with attribute and no parameters' => ['withoutParameters', ['any > ReadableState via Processing']],
]);

it('reads a transition without a handler method body', function () {
    expect(readHandler('notImplemented'))->toBe([]);
});

it('warns about code it can\'t read', function (string $method, array $transitions, array $messages) {
    $reader = HandlerReader::read(ReadableState::class, $method);
    $start = (new ReflectionMethod(ReadableState::class, $method))->getStartLine();

    expect(array_map(describeTransition(...), $reader->transitions))->toBe($transitions)
        ->and($reader->warnings)->toBe(array_map(
            fn (string $message, int $line) => 'ReadableState::'.$method.'() line '.($start + $line).': '.$message,
            $messages,
            array_keys($messages)
        ));
})->with([
    'targets' => ['unreadableTargets', ['any > Pending'], [
        2 => '"to" state "$event->to" can\'t be determined',
        3 => '"via" state "$event->via" can\'t be determined',
        4 => '"to" state "Order::class" can\'t be determined',
        5 => '"to" state "Working::VERSION" can\'t be determined',
        6 => '"to" state "static::$missing" can\'t be determined',
        7 => '"to" state "$this->model::class" can\'t be determined',
        8 => '"to" state "$this->class::$target" can\'t be determined',
        9 => '"to" state "static::${$this->a}" can\'t be determined',
        10 => '"to" state "Working::{$this->a}" can\'t be determined',
        11 => '"to" state "PHP_OS" can\'t be determined',
        12 => '"to" state "[Paused::class]" can\'t be determined',
    ]],
    'statements' => ['unreadableStatements', [], [
        6 => 'code within "switch" can\'t be read',
        11 => 'code within "while" can\'t be read',
    ]],
    'values' => ['unreadableValues', [], [
        3 => 'returned value "$this->model->next($event)" can\'t be read',
        6 => 'transition within a closure can\'t be read',
        12 => 'transition within a closure can\'t be read',
    ]],
    'objects that are not states' => ['finalStates', ['Paused > Cancelled'], [
        7 => 'returned value "new $this->class()" can\'t be read',
        10 => 'returned value "new Order()" can\'t be read',
    ]],
]);

it('reads which events are handled internally', function () {
    expect(readHandler('handleInternal', ReadableInternalState::class))->toBe([
        'Paused',
        'Resumed [!$this->unrelated($event)] [$this->a]',
        'Reset [!$this->unrelated($event)]',
        'Noted [!$this->unrelated($event)]',
    ])->and(HandlerReader::read(ReadableInternalState::class, 'handleInternal')->warnings)->toBe([]);
});

it('reads default entry', function () {
    expect(readHandler('defaultEntry', Processing::class))->toBe(['any > Working'])
        ->and(readHandler('defaultEntry', ReadableCompositeState::class))->toBe(['any [$this->a] > Completed', 'any [!$this->a] > Pending'])
        ->and(readHandler('defaultEntry', NoDefaultState::class))->toBe([])
        ->and(readHandler('defaultEntry', NonStateDefaultState::class))->toBe([]);
});

it('reads a method written on one line', function () {
    $file = tempnam(sys_get_temp_dir(), 'state');
    file_put_contents($file, '<?php abstract class OneLineState extends ReadableState {
        protected function before($event) {}
        protected function oneLine($event) { return $this->transitionToSelf($event); }
        protected function after($event) {}
    }');
    require $file;

    expect(readHandler('oneLine', 'OneLineState'))->toBe(['any > OneLineState via Processing'])
        ->and(readHandler('before', 'OneLineState'))->toBe([]);

    unlink($file);
});
