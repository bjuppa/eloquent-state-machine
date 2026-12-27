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

// Documents current behaviour: side effects run before the transaction commits, so work
// they queue may run before the new state is visible to other database connections.
it('processes side effects inside the transaction', function () {
    $event = Finished::make(order('Working'));
    $event->deferSideEffect(function () use (&$level) {
        $level = DB::transactionLevel();
    });

    $event->dispatchToStateOrFail();

    expect($level)->toBe(1);
});
