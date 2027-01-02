<?php

use Bjuppa\EloquentStateMachine\StateMachineServiceProvider;
use Illuminate\Console\Application as Artisan;
use Illuminate\Support\Facades\Artisan as ArtisanFacade;

it('registers commands only when running in console', function (bool $console) {
    Artisan::forgetBootstrappers();
    (fn () => $this->isRunningInConsole = $console)->call($this->app);

    (new StateMachineServiceProvider($this->app))->boot();

    expect(array_key_exists('state-machine:chart', ArtisanFacade::all()))->toBe($console);
})->with(['console' => true, 'web' => false]);
