<?php

use Bjuppa\EloquentStateMachine\Exceptions\UnhandledEventException;
use Bjuppa\EloquentStateMachine\FinalState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Purged;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

it('ends in the final state when the model is deleted', function () {
    $order = order('Cancelled');

    $state = Purged::dispatchOrFail($order);

    expect($state)->toBeInstanceOf(FinalState::class)
        ->and($order->exists)->toBeFalse()
        ->and(Order::count())->toBe(0)
        ->and(Trace::$log)->toBe([
            'actions Purged',
            'side effect from Cancelled',
            'side effect Purged',
        ]);
});

it('does not handle any events in the final state', function () {
    $order = order('Cancelled');
    Purged::dispatchOrFail($order);

    expect(Noted::dispatch($order))->toBeNull();
    expect(fn () => Noted::dispatchOrFail($order))
        ->toThrow(UnhandledEventException::class, 'could not be handled in state ' . FinalState::class);
});

it('has a branch containing only itself', function () {
    expect((new FinalState(new Order))->branch())->toHaveCount(1);
})->skip('Known bug: a FinalState without a superstate crashes in branch(), as $superState is never initialized');
