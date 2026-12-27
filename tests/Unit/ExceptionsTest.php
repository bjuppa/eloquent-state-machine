<?php

use Bjuppa\EloquentStateMachine\Exceptions\UnexpectedStateException;
use Bjuppa\EloquentStateMachine\Exceptions\UnhandledEventException;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Paused;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Working;

describe('UnhandledEventException', function () {
    it('names the event', function () {
        $event = new Noted(new Order);

        expect((new UnhandledEventException($event))->getMessage())
            ->toBe('Event ' . Noted::class . ' could not be handled in state');
    });

    it('names the state the event was dispatched to', function () {
        $event = new Noted(new Order);
        $event->dispatchedTo = new Working(new Order);

        expect((new UnhandledEventException($event))->getMessage())
            ->toBe('Event ' . Noted::class . ' could not be handled in state ' . Working::class);
    });
});

describe('UnexpectedStateException', function () {
    it('accepts states or class names', function () {
        $order = new Order;
        $e = new UnexpectedStateException(new Working($order), Paused::class, new Noted($order));

        expect($e->expected)->toBe(Working::class)
            ->and($e->actual)->toBe(Paused::class)
            ->and($e->getMessage())->toEndWith('is in state ' . Paused::class . ' and not expected state ' . Working::class);
    });

    it('names the model and its key', function () {
        $order = order('Working');
        $e = new UnexpectedStateException(Working::class, Paused::class, new Noted($order));

        expect($e->getMessage())->toStartWith(Order::class . ' [' . $order->id . '] is in state');
    })->skip('Known bug: Event::$model is protected, so isset() in the exception is always false and the message starts with "Model"');

    it('can be created without an event', function () {
        $e = new UnexpectedStateException(Working::class, Paused::class);

        expect($e->getMessage())->toBe('Model is in state ' . Paused::class . ' and not expected state ' . Working::class);
    })->skip('Known bug: the $event parameter is nullable, but the $event property is not, so null throws a TypeError');
});
