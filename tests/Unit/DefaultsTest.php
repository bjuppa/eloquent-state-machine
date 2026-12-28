<?php

use Bjuppa\EloquentStateMachine\CompositeState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\Support\State;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\OrderStateMachine;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Stray\StrayMachine;

/**
 * Call the protected event handlers of a state.
 *
 * @return array{internal: bool, handled: ?SimpleState}
 */
function handlersOf(State $state, StateEvent $event): array
{
    return (fn () => [
        'internal' => $this->handleInternal($event),
        'handled' => $this->handle($event),
    ])->call($state);
}

it('does not handle events in a simple, composite or root state by default', function (Closure $makeState) {
    $order = new Order;

    expect(handlersOf($makeState($order), new Noted($order)))->toBe(['internal' => false, 'handled' => null]);
})->with([
    'simple' => fn (Order $order) => new class($order) extends SimpleState
    {
        public static string $superStateClass = OrderStateMachine::class;
    },
    'composite' => fn (Order $order) => new class($order) extends CompositeState
    {
        public static string $superStateClass = OrderStateMachine::class;
    },
    'root' => fn (Order $order) => new StrayMachine($order),
]);

it('has no entry or exit actions in a simple or composite state by default', function (Closure $makeState) {
    $order = new Order(['progress' => 1]);
    $state = $makeState($order);

    $state->entry(new Noted($order));
    $state->exit(new Noted($order));

    expect($order->getDirty())->toBe(['progress' => 1]);
})->with([
    'simple' => fn (Order $order) => new class($order) extends SimpleState
    {
        public static string $superStateClass = OrderStateMachine::class;
    },
    'composite' => fn (Order $order) => new class($order) extends CompositeState
    {
        public static string $superStateClass = OrderStateMachine::class;
    },
]);

it('has no actions for an event by default', function () {
    $order = new Order(['progress' => 1]);
    $event = new class($order) extends StateEvent {};

    $event->processActions();
    $event->processSideEffects();

    expect($order->getDirty())->toBe(['progress' => 1]);
});
