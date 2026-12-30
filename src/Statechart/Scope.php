<?php

namespace Bjuppa\EloquentStateMachine\Statechart;

use Bjuppa\EloquentStateMachine\Support\State;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use ReflectionMethod;

/**
 * The method being read, giving meaning to the names used in its code.
 */
final readonly class Scope
{
    /**
     * @param  class-string<State>  $state  The state whose handler is being read.
     * @param  string|null  $eventVariable  Name of the parameter holding the event.
     * @param  bool  $returned  Is the return value of this method also the return value of the handler?
     */
    public function __construct(
        public string $state,
        public ReflectionMethod $method,
        public ?string $eventVariable,
        public bool $returned,
    ) {
        //
    }

    public function isEvent(Expr $expr): bool
    {
        return $expr instanceof Expr\Variable && $expr->name === $this->eventVariable;
    }

    public function className(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName');

        return match ($name->toLowerString()) {
            'static' => $this->state,
            'self' => $this->method->class,
            // @pest-mutate-ignore: RemoveStringCast
            'parent' => (string) get_parent_class($this->method->class),
            // The name resolver has resolved all other names. @pest-mutate-ignore: InstanceOfToTrue
            default => $resolved instanceof Name ? $resolved->toString() : $name->toString(),
        };
    }
}
