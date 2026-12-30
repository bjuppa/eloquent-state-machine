<?php

namespace Bjuppa\EloquentStateMachine\Statechart;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\NodeFinder;

/**
 * An expression that must be true for some code to be reached.
 */
final readonly class Condition
{
    public function __construct(public Expr $expr, public Scope $scope)
    {
        //
    }

    /**
     * Classes the event is compared to in this condition.
     *
     * @return list<string>
     */
    public function eventClasses(): array
    {
        $classes = [];

        foreach ((new NodeFinder)->findInstanceOf($this->expr, Expr\Instanceof_::class) as $check) {
            if ($check->class instanceof Node\Name && $this->scope->isEvent($check->expr)) {
                $classes[] = $this->scope->className($check->class);
            }
        }

        return $classes;
    }

    /**
     * What remains of this condition when the class of the event is known.
     *
     * @param  string|null  $event  Null for an event that is none of the classes it is compared to.
     */
    public function given(?string $event): Expr|bool
    {
        return $this->simplify($this->expr, $event);
    }

    private function simplify(Expr $expr, ?string $event): Expr|bool
    {
        if ($expr instanceof Expr\Instanceof_ && $expr->class instanceof Node\Name && $this->scope->isEvent($expr->expr)) {
            return $event !== null && is_a($event, $this->scope->className($expr->class), true);
        }

        if ($expr instanceof Expr\ConstFetch) {
            return match ($expr->name->toLowerString()) {
                'true' => true,
                'false' => false,
                default => $expr,
            };
        }

        if ($expr instanceof Expr\BooleanNot) {
            $negated = $this->simplify($expr->expr, $event);

            if (is_bool($negated)) {
                return ! $negated;
            }

            return $negated instanceof Expr\BooleanNot ? $negated->expr : new Expr\BooleanNot($negated);
        }

        // PHP parses the and/or operators as other expressions than && and ||.
        if ($expr instanceof Expr\BinaryOp\BooleanAnd || $expr instanceof Expr\BinaryOp\LogicalAnd) {
            return $this->combine($expr, $event, true);
        }

        if ($expr instanceof Expr\BinaryOp\BooleanOr || $expr instanceof Expr\BinaryOp\LogicalOr) {
            return $this->combine($expr, $event, false);
        }

        return $expr;
    }

    /**
     * @param  bool  $neutral  The value that doesn't affect the result: true for "and", false for "or".
     */
    private function combine(Expr\BinaryOp $expr, ?string $event, bool $neutral): Expr|bool
    {
        $left = $this->simplify($expr->left, $event);
        $right = $this->simplify($expr->right, $event);

        if ($left === $neutral) {
            return $right;
        }

        if ($right === $neutral) {
            return $left;
        }

        // Any other known value decides the result.
        if (is_bool($left) || is_bool($right)) {
            return ! $neutral;
        }

        return $neutral ? new Expr\BinaryOp\BooleanAnd($left, $right) : new Expr\BinaryOp\BooleanOr($left, $right);
    }
}
