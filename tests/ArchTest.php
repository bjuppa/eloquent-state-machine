<?php

arch('source code is free of debugging and legacy functions')
    ->preset()->php();

arch('source code only depends on the illuminate packages it requires')
    ->expect('Bjuppa\EloquentStateMachine')
    ->toOnlyUse([
        'Bjuppa\EloquentStateMachine',
        'Illuminate\Console',
        'Illuminate\Database',
        'Illuminate\Support',
        'PhpParser',
        'Symfony\Component\Console',
        'class_basename',
        'collect',
        'tap',
    ])
    ->ignoring('Bjuppa\EloquentStateMachine\Tests');

arch('only the statechart generator uses the suggested parser package')
    ->expect('PhpParser')
    ->toOnlyBeUsedIn([
        'Bjuppa\EloquentStateMachine\Statechart',
        'Bjuppa\EloquentStateMachine\Console',
    ]);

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
