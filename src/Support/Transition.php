<?php

namespace Bjuppa\EloquentStateMachine\Support;

use Bjuppa\EloquentStateMachine\Exceptions\InvalidTransitionException;
use Bjuppa\EloquentStateMachine\SimpleState;
use Bjuppa\EloquentStateMachine\StateEvent;

class Transition
{
    public string $from;

    /**
     * @var class-string<State>
     */
    public string $to;

    /**
     * @var class-string<State>|null
     */
    public ?string $via;

    protected State $source;

    /**
     * States to exit, innermost first.
     *
     * @var array<int, SubState>
     */
    protected array $exit = [];

    /**
     * States to enter, outermost first.
     *
     * @var array<int, SubState>
     */
    protected array $enter = [];

    /**
     * @param  class-string<State>  $to
     * @param  class-string<State>|null  $via
     */
    public function __construct(State $source, string $to, ?string $via = null)
    {
        $this->source = $source;

        $this->from = get_class($source);
        $this->to = $to;
        $this->via = $via;

        if ($via) {
            $this->buildPathVia($via);
        } else {
            $this->buildPath();
        }
    }

    public function execute(StateEvent $event): SimpleState
    {
        collect($this->exit)->each(fn (SubState $state) => $state->exit($event));

        $event->processActions();

        /* @var $destination State */
        $destination = collect($this->enter)->each(fn (SubState $state) => $state->entry($event))->last()
            // Nothing to enter when the target is already active, as for a transition to a superstate of
            // the source without a via state: the target stays entered and performs default entry.
            ?? $this->source->make($this->to);

        while (! $destination instanceof SimpleState) {
            $destination = $destination->defaultEntry($event);
        }

        return $destination;
    }

    protected function buildPathVia(string $viaStateName): void
    {
        $exit = collect($this->source->branch())
            ->takeUntil(fn (State $state) => get_class($state) === $viaStateName);

        // Only the root state is not a substate, so it is last in the branch.
        if ($exit->isNotEmpty() && ! $exit->last() instanceof SubState) {
            throw new InvalidTransitionException($this);
        }

        $this->exit = $exit->whereInstanceOf(SubState::class)->values()->all();

        $enter = collect($this->source->make($this->to)->branch())
            ->takeUntil(fn (State $state) => get_class($state) === $viaStateName)
            ->reverse();

        if ($enter->isNotEmpty() && ! $enter->first() instanceof SubState) {
            throw new InvalidTransitionException($this);
        }

        $this->enter = $enter->whereInstanceOf(SubState::class)->values()->all();

        if (! count($this->exit) && ! count($this->enter) && is_a($this->to, SimpleState::class, true)) {
            throw new InvalidTransitionException(
                $this,
                'A transition from '.$this->from.' to itself must exit and re-enter it: use transitionToSelf()'
            );
        }
    }

    protected function buildPath(): void
    {
        $sourceBranch = collect($this->source->branch());
        $targetBranch = collect($this->source->make($this->to)->branch());

        $common = $sourceBranch->first(function (State $source) use ($targetBranch) {
            return $targetBranch->contains(function (State $target) use ($source) {
                return $target->is($source);
            });
        });

        if (! $common) {
            throw new InvalidTransitionException($this);
        }

        $this->buildPathVia(get_class($common));
    }
}
