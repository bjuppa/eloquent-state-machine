<?php

namespace Bjuppa\EloquentStateMachine\Support;

use Bjuppa\EloquentStateMachine\Exceptions\UnexpectedStateException;
use Bjuppa\EloquentStateMachine\Exceptions\UnhandledEventException;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateMachineModel as Model;
use Closure;
use LogicException;
use Throwable;

abstract class Event
{
    /**
     * @var \Illuminate\Database\Eloquent\Model
     */
    protected Model $model;

    private array $actions = [];

    private array $sideEffects = [];

    public SimpleState $dispatchedTo;

    public function __construct(Model $model)
    {
        $this->model = $model;

        $this->actions = [function () {
            $this->actions();
        }];
    }

    public function getModel(): Model
    {
        return $this->model;
    }

    public static function make(...$construct): Event
    {
        return new static(...$construct);
    }

    abstract protected function actions(): void;

    /**
     * Defer a side effect, like sending a notification or queueing a job, until the state machine's
     * changes have been committed to the database.
     *
     * When the event is dispatched within an outer database transaction, side effects wait for it to
     * commit, and are discarded if it rolls back. A failing side effect can't undo the transition:
     * work that must be able to do that belongs in actions or entry and exit actions.
     */
    public function deferSideEffect(Closure $callback)
    {
        array_push($this->sideEffects, $callback);
    }

    public function processActions(): void
    {
        while (count($this->actions)) {
            array_shift($this->actions)();
        }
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
                return $this->consummate($this->model->getState()->dispatch($this));
            });
        } catch (Throwable $e) {
            $this->model->unsetRelations();
            $this->model->refresh();
            throw $e;
        }

        $this->processSideEffectsAfterCommit();

        return $state;
    }

    protected function consummate(State $state): State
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
                $this
            );
        }
    }
}
