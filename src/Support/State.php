<?php

namespace Bjuppa\EloquentStateMachine\Support;

use Bjuppa\EloquentStateMachine\Exceptions\UnhandledEventException;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use LogicException;

abstract class State
{
    /**
     * Model instance representing the extended state.
     */
    protected Model $model;

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    public function defaultEntry(StateEvent $event): SimpleState
    {
        throw new LogicException(get_class($this).' does not support default entry');
    }

    /**
     * Handle event while staying in the current simple state.
     *
     * Evaluate guard conditions and manipulate $this->model in here.
     * Defer any side effects on the event object, for processing after the changes are committed.
     *
     * Return true if event has been handled to stop it from propagating.
     *
     * @throws \Throwable
     */
    abstract protected function handleInternal(StateEvent $event): bool;

    /**
     * Handle event and transition into another state.
     *
     * Evaluate guard conditions and return next state using $this->transitionToState() in here.
     *
     * Returning a new state will stop the event from propagating.
     *
     * @throws \Throwable
     */
    abstract protected function handle(StateEvent $event): ?SimpleState;

    /**
     * Transition from the current state to another state.
     *
     * @param  class-string<State>  $to  Classname of the state to transition to.
     * @param  class-string<State>|null  $via  Optional classname of a common higher superstate to exit up to before entering again.
     */
    protected function transitionToState(StateEvent $event, string $to, ?string $via = null): SimpleState
    {
        return (new Transition($this, $to, $via))->execute($event);
    }

    public function is(State $state): bool
    {
        return get_class($this) === get_class($state) && $this->model->is($state->model);
    }

    /**
     * This state and its superstates, innermost first.
     *
     * @return non-empty-array<int, State>
     */
    public function branch(): array
    {
        return [$this];
    }

    public function branchContains(string $state): bool
    {
        if (! is_a($state, State::class, true)) {
            throw new InvalidArgumentException(
                $state.' is not a '.State::class
            );
        }

        return collect($this->branch())->contains(fn ($candidate) => $candidate instanceof $state);
    }

    /**
     * Make another state bound to the same model.
     *
     * @template TState of State
     *
     * @param  class-string<TState>  $state
     * @return TState
     */
    public function make(string $state): State
    {
        if (! is_a($state, State::class, true)) {
            throw new InvalidArgumentException(
                $state.' is not a '.State::class
            );
        }

        return new $state($this->model);
    }

    protected function dispatchInternal(StateEvent $event): bool
    {
        return $this->handleInternal($event);
    }

    protected function dispatchLocal(StateEvent $event): SimpleState
    {
        $state = $this->handle($event);

        if (! $state) {
            throw new UnhandledEventException($event);
        }

        return $state;
    }
}
