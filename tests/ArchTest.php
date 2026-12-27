<?php

arch('source code is free of debugging and legacy functions')
    ->preset()->php();

arch('source code only depends on the illuminate packages it requires')
    ->expect('Bjuppa\EloquentStateMachine')
    ->toOnlyUse([
        'Bjuppa\EloquentStateMachine',
        'Illuminate\Database',
        'Illuminate\Support',
        'collect',
        'tap',
    ])
    ->ignoring('Bjuppa\EloquentStateMachine\Tests');

arch('exceptions are logic exceptions')
    ->expect('Bjuppa\EloquentStateMachine\Exceptions')
    ->toExtend(LogicException::class)
    ->toHaveSuffix('Exception');

arch('state machine base classes are abstract')
    ->expect([
        'Bjuppa\EloquentStateMachine\RootState',
        'Bjuppa\EloquentStateMachine\CompositeState',
        'Bjuppa\EloquentStateMachine\SimpleState',
        'Bjuppa\EloquentStateMachine\StateEvent',
        'Bjuppa\EloquentStateMachine\ModelCreatedStateEvent',
        'Bjuppa\EloquentStateMachine\Support\State',
        'Bjuppa\EloquentStateMachine\Support\SubState',
        'Bjuppa\EloquentStateMachine\Support\Event',
    ])
    ->toBeAbstract();
