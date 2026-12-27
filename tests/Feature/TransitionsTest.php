<?php

use Bjuppa\EloquentStateMachine\Exceptions\InvalidTransitionException;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Cancelled;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Finished;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Paused;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Reset;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Restarted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Resumed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Started;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Transitioned;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Completed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Open;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\OrderStateMachine;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Pending;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Processing;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Working;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Stray\Stray;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

it('transitions between sibling states', function () {
    $order = order('Working');

    Paused::dispatchOrFail($order);

    expect($order->state)->toBe('Paused')
        ->and(Trace::$log)->toBe([
            'exit Working',
            'actions Paused',
            'entry Paused',
            'side effect Paused',
        ]);
});

it('performs default entry when transitioning into a composite state', function () {
    $order = order('Pending', ['approved' => true]);

    Started::dispatchOrFail($order);

    expect($order->state)->toBe('Working')
        ->and(Trace::$log)->toBe([
            'exit Pending',
            'actions Started',
            'entry Processing',
            'entry Working',
            'side effect Started',
        ]);
});

it('exits innermost states first and processes actions in the common superstate', function () {
    $order = order('Working');

    Finished::dispatchOrFail($order);

    expect($order->state)->toBe('Completed')
        ->and(Trace::$log)->toBe([
            'exit Working',
            'exit Processing',
            'exit Open',
            'actions Finished',
            'entry Completed',
            'side effect Finished',
        ]);
});

it('lets a superstate handle an event that the current state does not', function () {
    $order = order('Working');

    Cancelled::dispatchOrFail($order);

    expect($order->state)->toBe('Cancelled')
        ->and(Trace::$log)->toBe([
            'exit Working',
            'exit Processing',
            'exit Open',
            'actions Cancelled',
            'entry Cancelled',
            'side effect Cancelled',
        ]);
});

it('stays in the handling superstate when transitioning to one of its substates', function () {
    $order = order('Working');

    Reset::dispatchOrFail($order);

    expect($order->state)->toBe('Pending')
        ->and(Trace::$log)->toBe([
            'exit Working',
            'exit Processing',
            'actions Reset',
            'entry Pending',
            'side effect Reset',
        ]);
});

it('exits and re-enters the current state on a self-transition', function () {
    $order = order('Working');

    Restarted::dispatchOrFail($order);

    expect($order->state)->toBe('Working')
        ->and(Trace::$log)->toBe([
            'exit Working',
            'actions Restarted',
            'entry Working',
            'side effect Restarted',
        ]);
});

it('exits and re-enters states up to the superstate a transition goes via', function () {
    $order = order('Paused');

    Restarted::dispatchOrFail($order);

    expect($order->state)->toBe('Working')
        ->and(Trace::$log)->toBe([
            'exit Paused',
            'exit Processing',
            'actions Restarted',
            'entry Processing',
            'entry Working',
            'side effect Restarted',
        ]);
});

it('takes the shortest path when no via state is given', function () {
    $order = order('Paused');

    Resumed::dispatchOrFail($order);

    expect(Trace::$log)->toBe([
        'exit Paused',
        'actions Resumed',
        'entry Working',
        'side effect Resumed',
    ]);
});

it('exits and re-enters a composite state when a transition goes via its superstate', function () {
    $order = order('Working');

    Transitioned::dispatchOrFail($order, Processing::class, Open::class);

    expect($order->state)->toBe('Working')
        ->and(Trace::$log)->toBe([
            'exit Working',
            'exit Processing',
            'actions Transitioned',
            'entry Processing',
            'entry Working',
            'side effect Transitioned',
        ]);
});

describe('invalid transitions', function () {
    it('rejects a transition to a state in another state machine', function () {
        Transitioned::dispatchOrFail(order('Working'), Stray::class);
    })->throws(InvalidTransitionException::class, 'Could not find path between source and target states');

    it('rejects a transition via a state that is not a superstate of the source', function () {
        Transitioned::dispatchOrFail(order('Working'), Pending::class, Stray::class);
    })->throws(InvalidTransitionException::class);

    it('rejects a transition via a state that is not a superstate of the target', function () {
        Transitioned::dispatchOrFail(order('Working'), Completed::class, Open::class);
    })->throws(InvalidTransitionException::class);

    it('leaves the model unchanged after an invalid transition', function () {
        $order = order('Working');

        rescue(fn () => Transitioned::dispatchOrFail($order, Stray::class), report: false);

        expect($order->state)->toBe('Working');
    });

    it('rejects a transition to the source state itself without a via state', function () {
        Transitioned::dispatchOrFail(order('Working'), Working::class);
    })->throws(InvalidTransitionException::class)
        ->skip('Known bug: crashes with "Call to a member function defaultEntry() on null"');

    it('rejects a transition to a superstate of the source without a via state', function (string $target) {
        Transitioned::dispatchOrFail(order('Working'), $target);
    })->with([Processing::class, Open::class, OrderStateMachine::class])
        ->throws(InvalidTransitionException::class)
        ->skip('Known bug: crashes with "Call to a member function defaultEntry() on null"');
});
