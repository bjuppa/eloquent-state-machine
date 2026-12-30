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

        if ($expr instanceof Expr\BinaryOp\BooleanAnd || $expr instanceof Expr\BinaryOp\LogicalAnd) {
            $left = $this->simplify($expr->left, $event);
            $right = $this->simplify($expr->right, $event);

            return match (true) {
                $left === false || $right === false => false,
                $left === true => $right,
                $right === true => $left,
                default => new Expr\BinaryOp\BooleanAnd($left, $right),
            };
        }

        if ($expr instanceof Expr\BinaryOp\BooleanOr || $expr instanceof Expr\BinaryOp\LogicalOr) {
            $left = $this->simplify($expr->left, $event);
            $right = $this->simplify($expr->right, $event);

            return match (true) {
                $left === true || $right === true => true,
                $left === false => $right,
                $right === false => $left,
                default => new Expr\BinaryOp\BooleanOr($left, $right),
            };
        }

        return $expr;
    }
}
