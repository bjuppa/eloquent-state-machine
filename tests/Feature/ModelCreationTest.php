<?php

use Bjuppa\EloquentStateMachine\RootState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Created;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured\NonRootEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured\NoRootEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Pending;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Stray\Stray;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;
use Illuminate\Support\Facades\DB;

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

it('commits database work in the created event\'s actions together with the model', function () {
    // The action stores a separate row, which commits or rolls back on its own account.
    Trace::on('actions Created', fn () => DB::table('orders')->insert(['state' => 'Completed']));

    Order::create();

    expect(Order::pluck('state')->sort()->values()->all())->toBe(['Completed', 'Pending']);
});

it('rolls back database work in the created event\'s actions together with the model', function () {
    Trace::on('actions Created', fn () => DB::table('orders')->insert(['state' => 'Completed']));
    Trace::failOn('entry Pending');

    expect(fn () => Order::create())->toThrow(RuntimeException::class);
    expect(Order::count())->toBe(0);
});

it('requires the model to be recently created', function () {
    $order = Order::find(Order::create()->id);

    expect(fn () => Created::dispatchOrFail($order))->toThrow(
        LogicException::class,
        Order::class.' ['.$order->id.'] must be recently created when dispatching '.Created::class
    );
});

it('requires a root state to be named', function () {
    $order = Order::withoutEvents(fn () => Order::create());

    (new NoRootEvent($order))->dispatchToStateOrFail();
})->throws(DomainException::class, NoRootEvent::class.'::$rootStateClass must be specified');

it('requires the named root state to be a root state', function () {
    $order = Order::withoutEvents(fn () => Order::create());

    (new NonRootEvent($order))->dispatchToStateOrFail();
})->throws(DomainException::class, NonRootEvent::class.'::$rootStateClass '.Stray::class.' is not a '.RootState::class);
