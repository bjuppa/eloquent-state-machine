<?php

namespace Bjuppa\EloquentStateMachine;

use DomainException;
use LogicException;

/**
 * For transitioning new created models into an initial state, extend this class.
 *
 * In a handler for the "created" Eloquent event of your model,
 * statically call dispatch on your event class that extends this class.
 *
 * The handler runs within the transaction that inserts the model, as models with the HasState trait
 * always save in a transaction. So this event's actions and the entry actions of the initial states
 * commit or roll back together with the model: put database work that must not exist without the
 * model there. Deferred side effects wait until the model has been committed.
 * A failing side effect can't undo the creation, but the exception still reaches the caller.
 *
 * @see https://laravel.com/docs/eloquent#events-using-closures
 */
abstract class ModelCreatedStateEvent extends StateEvent
{
    /**
     * Classname of the root state to perform default entry into.
     *
     * Your root state class should extend
     *
     * @see RootState
     */
    protected string $rootStateClass;

    public function dispatchToStateOrFail(): SimpleState
    {
        if (! $this->model->wasRecentlyCreated) {
            throw new LogicException(
                get_class($this->model).' ['.$this->model->getKey().']'
                    .' must be recently created when dispatching '
                    .get_class($this)
            );
        }

        $state = $this->consummate($this->rootState()->defaultEntry($this));

        // The model is created within a transaction, so side effects wait for the model to be committed.
        $this->processSideEffectsAfterCommit();

        return $state;
    }

    protected function rootState(): RootState
    {
        if (! isset($this->rootStateClass)) {
            throw new DomainException(get_class($this).'::$rootStateClass must be specified');
        }
        if (! is_a($this->rootStateClass, RootState::class, true)) {
            throw new DomainException(
                get_class($this).'::$rootStateClass '.$this->rootStateClass.' is not a '.RootState::class
            );
        }
        $rootStateClass = $this->rootStateClass;

        return new $rootStateClass($this->model);
    }
}
