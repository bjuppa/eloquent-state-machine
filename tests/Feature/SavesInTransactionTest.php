<?php

use Bjuppa\EloquentStateMachine\Tests\Fixtures\Order;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->levels = [];
    Order::saving(fn () => $this->levels[] = DB::transactionLevel());
});

it('saves the model in a transaction', function () {
    order('Working')->update(['progress' => 1]);

    expect($this->levels)->toBe([1]);
});

it('does not nest transactions when using saveOrFail', function () {
    $order = order('Working');
    $order->progress = 1;

    $order->saveOrFail();

    expect($this->levels)->toBe([1])
        ->and(Order::find($order->id)->progress)->toBe(1);
});
