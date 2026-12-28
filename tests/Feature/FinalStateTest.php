<?php

use Bjuppa\EloquentStateMachine\Exceptions\InvalidTransitionException;
use Bjuppa\EloquentStateMachine\Exceptions\UnhandledEventException;
use Bjuppa\EloquentStateMachine\FinalState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Purged;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Transitioned;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\OrderStateMachine;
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
        ->toThrow(UnhandledEventException::class, 'could not be handled in state '.FinalState::class);
});

it('has a branch containing only itself when it has no superstate', function () {
    $state = new FinalState(new Order);

    expect($state->branch())->toBe([$state])
        ->and($state->branchContains(FinalState::class))->toBeTrue()
        ->and($state->branchContains(OrderStateMachine::class))->toBeFalse();
});

it('cannot be transitioned to when it has no superstate', function () {
    Transitioned::dispatchOrFail(order('Working'), FinalState::class);
})->throws(InvalidTransitionException::class);

it('can belong to a superstate', function () {
    $order = order('Cancelled');
    $state = new class($order) extends FinalState
    {
        public static string $superStateClass = OrderStateMachine::class;
    };

    expect($state->branch())->toHaveCount(2)
        ->and($state->branchContains(OrderStateMachine::class))->toBeTrue()
        ->and(fn () => $state->dispatch(new Noted($order)))->toThrow(UnhandledEventException::class);
});
