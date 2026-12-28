<?php

use Bjuppa\EloquentStateMachine\CompositeState;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\Support\State;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Noted;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured\NoDefaultState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured\NonStateDefaultState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured\NonStateSuperState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured\NoSuperState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured\SimpleSuperState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Completed;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Open;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\OrderStateMachine;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Paused;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Pending;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Processing;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\States\Working;

describe('branch', function () {
    it('lists a state and its superstates up to the root, innermost first', function () {
        $branch = (new Working(new Order))->branch();

        expect(array_map(get_class(...), $branch))->toBe([
            Working::class,
            Processing::class,
            Open::class,
            OrderStateMachine::class,
        ]);
    });

    it('binds every state in the branch to the same model', function () {
        $order = order('Working');

        foreach ((new Working($order))->branch() as $state) {
            expect($state->is($state->make(get_class($state))))->toBeTrue();
        }
    });

    it('contains only the root for the root state', function () {
        expect((new OrderStateMachine(new Order))->branch())->toHaveCount(1);
    });

    it('knows which states it contains, including through parent classes', function () {
        $state = new Working(new Order);

        expect($state->branchContains(Processing::class))->toBeTrue()
            ->and($state->branchContains(Open::class))->toBeTrue()
            ->and($state->branchContains(OrderStateMachine::class))->toBeTrue()
            ->and($state->branchContains(CompositeState::class))->toBeTrue()
            ->and($state->branchContains(Paused::class))->toBeFalse()
            ->and($state->branchContains(Completed::class))->toBeFalse();
    });

    it('rejects a class that is not a state', function () {
        (new Working(new Order))->branchContains(Order::class);
    })->throws(InvalidArgumentException::class, Order::class.' is not a '.State::class);
});

describe('make', function () {
    it('makes another state bound to the same model', function () {
        $order = order('Working');

        $state = (new Working($order))->make(Paused::class);

        expect($state)->toBeInstanceOf(Paused::class)
            ->and($state->is(new Paused($order)))->toBeTrue();
    });

    it('rejects a class that is not a state', function () {
        (new Working(new Order))->make(Order::class);
    })->throws(InvalidArgumentException::class, Order::class.' is not a '.State::class);

    it('lets the model make states, rejecting classes that are not states', function () {
        $order = new Order;
        $makeState = fn (string $class) => (fn () => $this->makeState($class))->call($order);

        expect($makeState(Working::class))->toBeInstanceOf(Working::class);

        $makeState(Order::class);
    })->throws(InvalidArgumentException::class, Order::class.' is not a '.State::class);
});

describe('is', function () {
    it('is the same state when class and model match', function () {
        $order = order('Working');

        expect((new Working($order))->is(new Working(Order::find($order->id))))->toBeTrue();
    });

    it('is not the same state for another class or another model', function () {
        $order = order('Working');

        expect((new Working($order))->is(new Paused($order)))->toBeFalse()
            ->and((new Working($order))->is(new Working(order('Working'))))->toBeFalse();
    });
});

describe('configuration', function () {
    it('requires a substate to name its superstate', function () {
        new NoSuperState(new Order);
    })->throws(DomainException::class, NoSuperState::class.'::$superStateClass must be specified');

    it('requires the superstate to be a state', function () {
        new NonStateSuperState(new Order);
    })->throws(DomainException::class, NonStateSuperState::class.'::$superStateClass ('.Order::class.') must be a '.State::class);

    it('does not allow a simple state as superstate', function () {
        new SimpleSuperState(new Order);
    })->throws(DomainException::class, SimpleSuperState::class.'::$superStateClass ('.Pending::class.') must not be a '.SimpleState::class);

    it('requires a default substate for default entry into a composite state', function () {
        (new NoDefaultState(new Order))->defaultEntry(new Noted(new Order));
    })->throws(DomainException::class, NoDefaultState::class.'::$defaultStateClass must be specified to handle default entry into the composite state');

    it('requires the default substate to be a state', function () {
        (new NonStateDefaultState(new Order))->defaultEntry(new Noted(new Order));
    })->throws(DomainException::class, NonStateDefaultState::class.'::$defaultStateClass ('.Order::class.') must be a '.State::class);

    it('does not support default entry into a simple state', function () {
        (new Working(new Order))->defaultEntry(new Noted(new Order));
    })->throws(LogicException::class, Working::class.' does not support default entry');
});
