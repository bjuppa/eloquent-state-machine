<?php

use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Finished;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;
use Illuminate\Support\Facades\DB;

it('processes deferred side effects after all actions, in the order they were deferred', function () {
    $order = order('Working');
    $event = Finished::make($order);
    $event->deferSideEffect(fn () => Trace::record('side effect deferred before dispatch'));

    $event->dispatchToStateOrFail();

    expect(Trace::$log)->toBe([
        'exit Working',
        'exit Processing',
        'exit Open',
        'actions Finished',
        'entry Completed',
        'side effect deferred before dispatch',
        'side effect Finished',
    ]);
});

it('processes side effects after the new state has been stored and verified', function () {
    $order = order('Working');
    $event = Finished::make($order);
    $event->deferSideEffect(function () use ($order, &$seen) {
        $seen = Order::find($order->id)->state;
    });

    $event->dispatchToStateOrFail();

    expect($seen)->toBe('Completed');
});

it('processes side effects after the transaction has been committed', function () {
    $event = Finished::make(order('Working'));
    $event->deferSideEffect(function () use (&$level) {
        $level = DB::transactionLevel();
    });

    $event->dispatchToStateOrFail();

    expect($level)->toBe(0);
});

it('waits for an outer transaction to commit before processing side effects', function () {
    $order = order('Working');

    DB::transaction(function () use ($order) {
        Finished::dispatchOrFail($order);

        expect(Trace::$log)->not->toContain('side effect Finished');
    });

    expect(Trace::$log)->toContain('side effect Finished');
});

it('discards side effects when an outer transaction rolls back', function () {
    $order = order('Working');

    rescue(fn () => DB::transaction(function () use ($order) {
        Finished::dispatchOrFail($order);
        throw new RuntimeException('Outer transaction fails');
    }), report: false);

    expect(Trace::$log)->not->toContain('side effect Finished')
        ->and(Order::find($order->id)->state)->toBe('Working');
});

it('processes side effects of a created model after the model has been committed', function () {
    Trace::on('side effect Created', function () use (&$level) {
        $level = DB::transactionLevel();
    });

    Order::create();

    expect($level)->toBe(0);
});

describe('without a transaction manager, as with Eloquent outside a Laravel app', function () {
    beforeEach(fn () => DB::connection()->unsetTransactionManager());

    it('processes side effects after the transaction has been committed', function () {
        Finished::dispatchOrFail(order('Working'));

        expect(Trace::$log)->toContain('side effect Finished');
    });

    it('cannot defer side effects within an outer transaction', function () {
        $order = order('Working');

        expect(fn () => DB::transaction(fn () => Finished::dispatchOrFail($order)))
            ->toThrow(RuntimeException::class, 'Transactions Manager has not been set.');
        expect(Order::find($order->id)->state)->toBe('Working');
    });
});
