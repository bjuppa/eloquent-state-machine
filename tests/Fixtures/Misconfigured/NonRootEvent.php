<?php

namespace Bjuppa\EloquentStateMachine\Tests\Fixtures\Misconfigured;

use Bjuppa\EloquentStateMachine\ModelCreatedStateEvent;
use Bjuppa\EloquentStateMachine\Tests\Fixtures\Stray\Stray;

class NonRootEvent extends ModelCreatedStateEvent
{
    protected string $rootStateClass = Stray::class;
}
