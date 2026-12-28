<?php

namespace Bjuppa\EloquentStateMachine\Eloquent;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait CanLockPessimistically
{
    /**
     * Indicates whether row locking is currently enabled on select statements on the model.
     *
     * true: update lock
     * false: shared lock
     * null: no locking (default)
     *
     * @var bool
     */
    protected static $lockPessimistically = null;

    /**
     * Execute a Closure within a transaction, after refreshing the model and
     * setting an update lock on the database row.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     *
     * @throws \Throwable
     */
    public function transactionWithRefreshForUpdate(Closure $callback)
    {
        return $this->getConnection()->transaction(function () use ($callback) {
            $this->refreshForUpdate();

            return $callback();
        });
    }

    /**
     * Reload the current model without any relations and set update lock
     * on the database row for the current transaction.
     *
     * @see Model::refresh()
     *
     * @return $this
     *
     * @throws \Throwable
     */
    public function refreshForUpdate()
    {
        $this->unsetRelations();

        return $this->lockSelectedModelsForUpdate(function () {
            return $this->refresh();
        });
    }

    /**
     * Execute a Closure, adding update locks to selected models.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     *
     * @throws \Throwable
     */
    public function lockSelectedModelsForUpdate(Closure $callback)
    {
        return $this->lockSelectedModels(true, $callback);
    }

    /**
     * Execute a Closure, adding shared locks to selected models.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     *
     * @throws \Throwable
     */
    public function lockSelectedModelsForShare(Closure $callback)
    {
        return $this->lockSelectedModels(false, $callback);
    }

    /**
     * Execute a Closure, adding locks to selected models.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     *
     * @throws \Throwable
     */
    private function lockSelectedModels(bool $type, Closure $callback)
    {
        $previousLock = self::$lockPessimistically;
        self::$lockPessimistically = $type;

        try {
            return $callback();
        } finally {
            self::$lockPessimistically = $previousLock;
        }
    }

    /**
     * Get a new query builder, having locking selects when applicable.
     *
     * @see Model::newModelQuery
     *
     * @return Builder<static>
     */
    public function newModelQuery()
    {
        return tap(parent::newModelQuery(), function ($query) {
            if (self::$lockPessimistically === true) {
                $query->lockForUpdate();
            } elseif (self::$lockPessimistically === false) {
                $query->sharedLock();
            }
        });
    }

    /**
     * @see Model::getConnection
     *
     * @return Connection
     */
    abstract public function getConnection();
}
