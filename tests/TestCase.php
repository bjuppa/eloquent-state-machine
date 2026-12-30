<?php

namespace Bjuppa\EloquentStateMachine\Tests;

use Bjuppa\EloquentStateMachine\StateMachineServiceProvider;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Trace;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [StateMachineServiceProvider::class];
    }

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

    protected function tearDown(): void
    {
        // Close this test's connections now: a discarded application keeps them open until
        // garbage collection, which can exhaust PostgreSQL's limit of 100 connections.
        foreach (array_keys(DB::getConnections()) as $name) {
            DB::disconnect($name);
        }

        parent::tearDown();
    }
}
