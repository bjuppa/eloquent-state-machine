<?php

use Bjuppa\EloquentStateMachine\Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests run inside a minimal Laravel application booted by
| Orchestra Testbench, giving them a database connection and the
| framework's testing helpers.
|
*/

pest()->extend(TestCase::class)->in('Feature');
