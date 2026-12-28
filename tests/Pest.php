<?php

use Bjuppa\EloquentStateMachine\Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests run inside a minimal Laravel application booted by
| Orchestra Testbench, giving them a database connection and the
| framework's testing helpers.
|
*/

pest()->extend(TestCase::class)->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;

/**
 * Store an order directly in the given state, without running the state machine.
 */
function order(string $state = 'Pending', array $attributes = []): Order
{
    new Order; // Boot the model, so its event listeners register with the dispatcher.

    return Order::withoutEvents(fn () => Order::create(['state' => $state, ...$attributes]));
}
