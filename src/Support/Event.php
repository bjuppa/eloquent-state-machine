<?php

namespace Bjuppa\EloquentStateMachine\Support;

use Bjuppa\EloquentStateMachine\Exceptions\UnexpectedStateException;
use Bjuppa\EloquentStateMachine\Exceptions\UnhandledEventException;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Bjuppa\EloquentStateMachine\StateMachineModel as Model;
use Closure;
use LogicException;
use Throwable;

abstract class Event
{
    /**
     * @var Model&\Illuminate\Database\Eloquent\Model
     */
    protected Model $model;

    private bool $actionsProcessed;

    /**
     * @var array<int, Closure(): void>
     */
    private array $sideEffects = [];

    public SimpleState $dispatchedTo;

    /**
     * @param  Model&\Illuminate\Database\Eloquent\Model  $model
     */
    public function __construct(Model $model)
    {
        $this->model = $model;
        $this->actionsProcessed = false;
    }

    /**
     * @return Model&\Illuminate\Database\Eloquent\Model
     */
    public function getModel(): Model
    {
        return $this->model;
    }

    /**
     * Make an event, passing any arguments to the constructor of the event class.
     */
    public static function make(mixed ...$construct): static
    {
        // Event classes take their model and any payload in their constructors, so these differ.
        return new static(...$construct); // @phpstan-ignore new.static
    }

    abstract protected function actions(): void;

    /**
     * Defer a side effect, like sending a notification or queueing a job, until the state machine's
     * changes have been committed to the database.
     *
     * When the event is dispatched within an outer database transaction, side effects wait for it to
     * commit, and are discarded if it rolls back. A failing side effect can't undo the transition:
     * work that must be able to do that belongs in actions or entry and exit actions.
     *
     * @param  Closure(): void  $callback
     * @return void
     */
    public function deferSideEffect(Closure $callback)
    {
        array_push($this->sideEffects, $callback);
    }

    /**
     * Process the event's actions, unless they have already been processed.
     */
    public function processActions(): void
    {
        if ($this->actionsProcessed) {
            return;
        }

        $this->actionsProcessed = true;
        $this->actions();
    }

    public function processSideEffects(): void
    {
        while (count($this->sideEffects)) {
            array_shift($this->sideEffects)();
        }
    }

    public function dispatchToState(): ?SimpleState
    {
        try {
            return $this->dispatchToStateOrFail();
        } catch (UnhandledEventException $e) {
            return null;
        }
    }

    public function dispatchToStateOrFail(): SimpleState
    {
        if ($this->model->isDirty()) {
            throw new LogicException(
                get_class($this->model).' ['.$this->model->getKey().']'
                    .' must not be dirty when dispatching '
                    .get_class($this)
                    .' to state'
            );
        }

        try {
            $state = $this->model->transactionWithRefreshForUpdate(function () {
                return $this->consummate($this->model->getState()->dispatch($this->stateEvent()));
            });
        } catch (Throwable $e) {
            $this->model->unsetRelations();
            $this->model->refresh();
            throw $e;
        }

        $this->processSideEffectsAfterCommit();

        return $state;
    }

    protected function consummate(SimpleState $state): SimpleState
    {
        $this->processActions();
        $this->assertCurrentState($state);

        return $state;
    }

    /**
     * Process side effects now if no transaction is open, or else after the outermost transaction commits.
     */
    protected function processSideEffectsAfterCommit(): void
    {
        $connection = $this->model->getConnection();

        // afterCommit() already runs callbacks immediately outside a transaction, but it throws if the
        // connection has no transaction manager, as with Eloquent through Capsule outside a Laravel app.
        if ($connection->transactionLevel() === 0) {
            $this->processSideEffects();

            return;
        }

        $connection->afterCommit(fn () => $this->processSideEffects());
    }

    public function assertCurrentState(State $state): void
    {
        $this->model->unsetRelations();
        $this->model->refresh();
        if (! $state->is($this->model->getState())) {
            throw new UnexpectedStateException(
                $state,
                $this->model->getState(),
                $this->stateEvent()
            );
        }
    }

    /**
     * StateEvent is the only subclass of this class: states handle StateEvent objects.
     */
    private function stateEvent(): StateEvent
    {
        return $this; // @phpstan-ignore return.type
    }
}
