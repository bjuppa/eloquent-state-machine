<?php

use Bjuppa\EloquentStateMachine\ModelCreatedStateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Created;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Pending;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Stray\Stray;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;

it('enters the initial state through default entry when a model is created', function () {
    $order = Order::create();

    expect($order->state)->toBe('Pending')
        ->and($order->getState())->toBeInstanceOf(Pending::class)
        ->and(Trace::$log)->toBe([
            'actions Created',
            'entry Open',
            'entry Pending',
            'side effect Created',
        ]);
});

it('rolls back the creation of the model when entering the initial state fails', function () {
    Trace::failOn('entry Pending');

    expect(fn () => Order::create())->toThrow(RuntimeException::class);
    expect(Order::count())->toBe(0);
});

it('requires the model to be recently created', function () {
    $order = Order::find(Order::create()->id);

    Created::dispatchOrFail($order);
})->throws(LogicException::class, 'must be recently created when dispatching ' . Created::class);

it('requires a root state to be named', function () {
    $order = Order::withoutEvents(fn () => Order::create());

    (new class($order) extends ModelCreatedStateEvent {})->dispatchToStateOrFail();
})->throws(DomainException::class, '::$rootStateClass must be specified');

it('requires the named root state to be a root state', function () {
    $order = Order::withoutEvents(fn () => Order::create());

    (new class($order) extends ModelCreatedStateEvent
    {
        protected string $rootStateClass = Stray::class;
    })->dispatchToStateOrFail();
})->throws(DomainException::class, Stray::class . ' is not a ');
