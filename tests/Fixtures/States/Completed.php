<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\States;

use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Illuminate\Database\Eloquent\Model;

class Completed extends SimpleState
{
    use StoresCurrentState;

    public static string $superStateClass = OrderStateMachine::class;

    /**
     * @var Order
     */
    protected Model $model;
}
