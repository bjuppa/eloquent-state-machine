<?php

namespace Bjuppa\EloquentStateMachine\Eloquent;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Throwable;

trait SavesInTransaction
{
    /**
     * Always save the model to the database using transaction.
     *
     * @see Model::save
     * @see Model::saveOrFail
     *
     * @param  array<string, mixed>  $options
     * @return bool
     *
     * @throws Throwable
     */
    public function save(array $options = [])
    {
        return $this->getConnection()->transaction(function () use ($options) {
            return parent::save($options);
        });
    }

    /**
     * Avoid double transactions.
     *
     * @see Model::saveOrFail
     *
     * @param  array<string, mixed>  $options
     * @return bool
     *
     * @throws Throwable
     */
    public function saveOrFail(array $options = [])
    {
        return $this->save();
    }

    /**
     * @see Model::getConnection
     *
     * @return Connection
     */
    abstract public function getConnection();
}
