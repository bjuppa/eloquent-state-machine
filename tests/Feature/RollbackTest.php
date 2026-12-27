<?php

use Bjuppa\EloquentStateMachine\Exceptions\UnexpectedStateException;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Corrupted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Finished;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Paused;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Working;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

it('rolls back and rethrows when a step of a transition fails', function (string $step) {
    $order = order('Working');
    Trace::failOn($step);

    expect(fn () => Finished::dispatchOrFail($order))->toThrow(RuntimeException::class, $step);

    expect($order->state)->toBe('Working')
        ->and(Order::find($order->id)->state)->toBe('Working');
})->with([
    'exit action' => 'exit Processing',
    'event action' => 'actions Finished',
    'entry action' => 'entry Completed',
    'side effect' => 'side effect Finished',
]);

it('rethrows other exceptions than unhandled events from dispatch', function () {
    Trace::failOn('entry Completed');

    Finished::dispatch(order('Working'));
})->throws(RuntimeException::class);

it('rolls back changes made by an internal event', function () {
    $order = order('Working');
    Trace::failOn('side effect Noted');

    expect(fn () => Noted::dispatchOrFail($order))->toThrow(RuntimeException::class);

    expect($order->notes)->toBe(0)
        ->and(Order::find($order->id)->notes)->toBe(0);
});

it('rolls back when the model does not end up in the state the state machine expects', function () {
    $order = order('Working');

    try {
        Corrupted::dispatchOrFail($order);
        $this->fail('Expected an UnexpectedStateException');
    } catch (UnexpectedStateException $e) {
        expect($e->expected)->toBe(Working::class)
            ->and($e->actual)->toBe(Paused::class)
            ->and($e->event)->toBeInstanceOf(Corrupted::class);
    }

    expect($order->state)->toBe('Working')
        ->and(Order::find($order->id)->state)->toBe('Working')
        ->and(Trace::$log)->not->toContain('side effect Corrupted');
});
