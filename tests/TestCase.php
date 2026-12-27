<?php

namespace Bjuppa\EloquentStateMachine\Tests;

use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tables are recreated rather than wrapped in a transaction, so tests
        // can observe the transactions the state machine opens itself.
        Schema::dropIfExists('orders');
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('state')->nullable();
            $table->boolean('approved')->default(false);
            $table->unsignedInteger('progress')->default(0);
            $table->unsignedInteger('notes')->default(0);
        });

        Trace::reset();
    }
}
