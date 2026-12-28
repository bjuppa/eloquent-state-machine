<?php

use Bjuppa\EloquentStateMachine\Exceptions\UnhandledEventException;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Finished;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Progressed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Resumed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Started;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Completed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Pending;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Working;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

describe('internal events', function () {
    it('handles an internal event without leaving the state', function () {
        $order = order('Working');

        $state = Progressed::dispatchOrFail($order);

        expect($state)->toBeInstanceOf(Working::class)
            ->and($order->progress)->toBe(1)
            ->and(Trace::$log)->toBe(['actions Progressed', 'side effect Progressed']);
    });

    it('passes internal events up to superstates until one handles it', function () {
        $order = order('Pending');

        Noted::dispatchOrFail($order);

        expect($order->notes)->toBe(1)
            ->and($order->state)->toBe('Pending');
    });

    it('stops an internal event at the innermost state that handles it', function () {
        $order = order('Paused');

        Progressed::dispatchOrFail($order);

        expect($order->progress)->toBe(0)
            ->and($order->state)->toBe('Paused');
    });
});

describe('dispatching', function () {
    it('returns the committed state and records where the event was dispatched to', function () {
        $order = order('Working');
        $event = Finished::make($order);

        $state = $event->dispatchToStateOrFail();

        expect($state)->toBeInstanceOf(Completed::class)
            ->and($state->is($order->getState()))->toBeTrue()
            ->and($event->dispatchedTo)->toBeInstanceOf(Working::class);
    });

    it('refreshes the model from the database before handling the event', function () {
        $order = order('Pending');
        Order::whereKey($order->id)->update(['approved' => true]);

        expect(Started::dispatch($order))->toBeInstanceOf(Working::class);
    });

    it('refuses to dispatch to a model with unsaved changes', function () {
        $order = order('Working');
        $order->progress = 5;

        expect(fn () => Progressed::dispatch($order))->toThrow(
            LogicException::class,
            Order::class.' ['.$order->id.'] must not be dirty when dispatching '.Progressed::class.' to state'
        );
    });
});

describe('unhandled events', function () {
    it('returns null and leaves the model unchanged when no state handles the event', function () {
        $order = order('Pending');

        expect(Resumed::dispatch($order))->toBeNull()
            ->and($order->state)->toBe('Pending')
            ->and(Order::find($order->id)->state)->toBe('Pending');
    });

    it('throws when dispatched with dispatchOrFail', function () {
        Resumed::dispatchOrFail(order('Pending'));
    })->throws(UnhandledEventException::class, 'Event '.Resumed::class.' could not be handled in state '.Pending::class);

    it('treats an event as unhandled when a guard condition is not met', function () {
        $order = order('Pending', ['approved' => false]);

        expect(Started::dispatch($order))->toBeNull()
            ->and($order->state)->toBe('Pending');
    });

    it('does not process actions or side effects of an unhandled event', function () {
        Resumed::dispatch(order('Pending'));

        expect(Trace::$log)->not->toContain('actions Resumed')
            ->and(Trace::$log)->not->toContain('side effect Resumed');
    });

    // Documents current behaviour: states are exited while the event bubbles up, before
    // any superstate has decided to handle it. Database changes are rolled back, but
    // exit actions with effects outside the database will already have happened.
    it('runs exit actions of the states an unhandled event bubbles up through', function () {
        Resumed::dispatch(order('Pending'));

        expect(Trace::$log)->toBe(['exit Pending', 'exit Open']);
    });
});

describe('relations', function () {
    it('drops relations loaded while handling an event', function () {
        $order = order('Working');
        Trace::on('entry Completed', fn () => $order->setRelation('stale', new Order));

        Finished::dispatchOrFail($order);

        expect($order->getRelations())->toBe([]);
    });

    it('drops relations loaded while handling an event that fails', function () {
        $order = order('Working');
        Trace::on('entry Completed', fn () => $order->setRelation('stale', new Order));
        Trace::failOn('entry Completed');

        expect(fn () => Finished::dispatchOrFail($order))
            ->toThrow(RuntimeException::class, 'Failed on purpose at: entry Completed');
        expect($order->getRelations())->toBe([]);
    });
});
