<?php

use Bjuppa\EloquentStateMachine\Tests\Fixtures\Events\Finished;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * The SQL of a select of one order by key, as the model's refresh() builds it.
 */
function lockedRefreshSql(Order $order, ?bool $lock): string
{
    $query = Order::query()->toBase()->where('id', $order->id)->limit(1);

    return match ($lock) {
        true => $query->lockForUpdate()->toSql(),
        false => $query->sharedLock()->toSql(),
        null => $query->toSql(),
    };
}

/**
 * Capture the SQL of every query run by the callback.
 */
function capturedSql(Closure $callback): array
{
    $queries = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });

    $callback();

    return $queries;
}

describe('locking selects', function () {
    it('does not lock selects by default', function () {
        expect(Order::query()->getQuery()->lock)->toBeNull();
    });

    it('adds an update lock to selects within lockSelectedModelsForUpdate', function () {
        $lock = order()->lockSelectedModelsForUpdate(fn () => Order::query()->getQuery()->lock);

        expect($lock)->toBeTrue()
            ->and(Order::query()->getQuery()->lock)->toBeNull();
    });

    it('adds a shared lock to selects within lockSelectedModelsForShare', function () {
        $lock = order()->lockSelectedModelsForShare(fn () => Order::query()->getQuery()->lock);

        expect($lock)->toBeFalse()
            ->and(Order::query()->getQuery()->lock)->toBeNull();
    });

    it('restores the previous lock after nested locking', function () {
        $order = order();

        $locks = $order->lockSelectedModelsForShare(fn () => [
            $order->lockSelectedModelsForUpdate(fn () => Order::query()->getQuery()->lock),
            Order::query()->getQuery()->lock,
        ]);

        expect($locks)->toBe([true, false]);
    });

    it('stops locking selects when the callback throws', function () {
        rescue(fn () => order()->lockSelectedModelsForUpdate(fn () => throw new RuntimeException), report: false);

        expect(Order::query()->getQuery()->lock)->toBeNull();
    });

    it('refreshes the model with an update lock', function () {
        $order = order('Working');
        Order::whereKey($order->id)->update(['progress' => 3]);

        $queries = capturedSql(fn () => $order->refreshForUpdate());

        expect($queries)->toBe([lockedRefreshSql($order, true)])
            ->and($order->progress)->toBe(3);
    });

    it('drops loaded relations when refreshing for update', function () {
        $order = order('Working');
        $order->setRelation('stale', new Order);

        $order->refreshForUpdate();

        expect($order->getRelations())->toBe([]);
    });

    it('refreshes the model with an update lock inside a transaction', function () {
        $order = order('Working');

        $result = $order->transactionWithRefreshForUpdate(fn () => DB::transactionLevel());

        expect($result)->toBe(1);
    });

    it('starts handling an event by selecting the model with an update lock', function () {
        $order = order('Working');

        $queries = capturedSql(fn () => Finished::dispatchOrFail($order));

        expect($queries[0])->toBe(lockedRefreshSql($order, true));
    });

    it('generates locking sql on databases that support row locks', function () {
        $order = order();

        expect(lockedRefreshSql($order, true))->toContain(' for update')
            ->and(lockedRefreshSql($order, false))->not->toBe(lockedRefreshSql($order, null));
    })->skip(fn () => DB::getDriverName() === 'sqlite', 'SQLite has no row locks');
});

describe('row locks', function () {
    beforeEach(function () {
        if (DB::getDriverName() === 'sqlite') {
            $this->markTestSkipped('SQLite has no row locks');
        }

        // A second connection to the same database, acting as a concurrent process.
        config(['database.connections.other' => config('database.connections.'.DB::getDefaultConnection())]);
    });

    afterEach(function () {
        DB::purge('other');
    });

    /**
     * Try to lock the order's row from the other connection, without waiting for it.
     */
    function lockFromOtherConnection(Order $order): bool
    {
        try {
            DB::connection('other')->transaction(
                fn () => DB::connection('other')->table('orders')->where('id', $order->id)->lock('for update nowait')->first()
            );

            return true;
        } catch (QueryException) {
            return false;
        }
    }

    it('can lock an order that is not handling an event', function () {
        expect(lockFromOtherConnection(order('Working')))->toBeTrue();
    });

    it('locks the row from other connections before the state machine changes anything', function () {
        $order = order('Working');
        // Exiting the first state is the first step of the transition, before any writes.
        Trace::on('exit Working', function () use ($order, &$lockedBeforeWrites) {
            $lockedBeforeWrites = lockFromOtherConnection($order);
        });

        Finished::dispatchOrFail($order);

        expect($lockedBeforeWrites)->toBeFalse();
    });

    it('keeps the row locked until the state machine has committed its changes', function () {
        $order = order('Working');
        // Entering the target state is the last step of the transition.
        Trace::on('entry Completed', function () use ($order, &$lockedAtLastStep) {
            $lockedAtLastStep = lockFromOtherConnection($order);
        });

        Finished::dispatchOrFail($order);

        expect($lockedAtLastStep)->toBeFalse();
    });

    it('releases the row lock before processing side effects', function () {
        $order = order('Working');
        $event = Finished::make($order);
        $event->deferSideEffect(function () use ($order, &$lockedDuringSideEffects) {
            $lockedDuringSideEffects = lockFromOtherConnection($order);
        });

        $event->dispatchToStateOrFail();

        expect($lockedDuringSideEffects)->toBeTrue();
    });

    it('releases the row lock when handling an event fails', function () {
        $order = order('Working');
        $event = Finished::make($order);
        $event->deferSideEffect(fn () => throw new RuntimeException);

        rescue(fn () => $event->dispatchToStateOrFail(), report: false);

        expect(lockFromOtherConnection($order))->toBeTrue();
    });

    it('lets other connections read the row without locking while an event is handled', function () {
        $order = order('Working');
        Trace::on('entry Completed', function () use ($order, &$readState) {
            $readState = DB::connection('other')->table('orders')->where('id', $order->id)->value('state');
        });

        Finished::dispatchOrFail($order);

        expect($readState)->toBe('Working');
    });
});
