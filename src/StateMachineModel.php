<?php

namespace Bjuppa\EloquentStateMachine;

use Bjuppa\EloquentStateMachine\Eloquent\HasState;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Concerns\HasAttributes;
use Illuminate\Database\Eloquent\Concerns\HasRelationships;
use Illuminate\Database\Eloquent\Model;

/**
 * Make your model implement this interface, and also use the HasState trait:
 *
 * @see HasState
 */
interface StateMachineModel
{
    /**
     * Logic determining the state this model is currently in.
     *
     * Always implement this in your model class.
     *
     * Current state may be stored directly in a database column, but you are free to use
     * any logic involving the attributes and relationships of the current model.
     *
     * After determining the current state, call $this->makeState()
     * passing the desired classname and return it.
     *
     * @see HasState::makeState
     *
     * @throws \Throwable
     */
    public function getState(): SimpleState;

    /**
     * This method is already implemented for you through the HasState trait.
     *
     * @see Bjuppa\EloquentStateMachine\Eloquent\CanLockPessimistically
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function transactionWithRefreshForUpdate(Closure $callback);

    /**
     * The methods below are already provided by the Eloquent Model
     *
     * @see Model
     */

    /**
     * @see Model::getConnection
     *
     * @return Connection
     */
    public function getConnection();

    /**
     * @see Model::refresh
     *
     * @return $this
     */
    public function refresh();

    /**
     * @see Model::getKey
     *
     * @return int|string|null
     */
    public function getKey();

    /**
     * @see Model::is
     *
     * @param  Model|null  $model
     * @return bool
     */
    public function is($model);

    /**
     * @see HasAttributes::isDirty
     *
     * @param  array<int, string>|string|null  $attributes
     * @return bool
     */
    public function isDirty($attributes = null);

    /**
     * @see HasRelationships::unsetRelations
     *
     * @return $this
     */
    public function unsetRelations();
}
