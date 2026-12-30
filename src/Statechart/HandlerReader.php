<?php

namespace Bjuppa\EloquentStateMachine\Statechart;

use Bjuppa\EloquentStateMachine\Support\HasDefaultSubState;
use Bjuppa\EloquentStateMachine\Support\State;
use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard as Printer;
use ReflectionClass;
use ReflectionMethod;

/**
 * Reads the code of a state's event handlers, without running it.
 *
 * Follows the conditions leading to each transition through if, match, ternaries and early returns,
 * and through calls that pass the event on to other methods of the state. Adds a warning about
 * code that may contain transitions but can't be read.
 */
final class HandlerReader
{
    /**
     * @var list<ChartTransition>
     */
    public array $transitions = [];

    /**
     * @var list<string>
     */
    public array $warnings = [];

    /**
     * Methods currently being read, to stop at recursive calls.
     *
     * @var array<ReflectionMethod>
     */
    private array $reading = [];

    /**
     * @param  class-string<State>  $state
     * @param  bool  $internal  Read which events are handled by returning true, rather than transitions.
     */
    private function __construct(private readonly string $state, private readonly bool $internal)
    {
        //
    }

    /**
     * @param  class-string<State>  $state
     */
    public static function read(string $state, string $method): self
    {
        $reader = new self($state, $method === 'handleInternal');
        $reader->readMethod(new ReflectionMethod($state, $method), 0, [], true);

        return $reader;
    }

    /**
     * Value of a static property naming a state, or null if it is not set to a state.
     *
     * @return class-string<State>|null
     */
    public static function stateProperty(string $class, string $property): ?string
    {
        $value = property_exists($class, $property) && isset($class::$$property) ? $class::$$property : null;

        return is_string($value) && is_a($value, State::class, true) ? $value : null;
    }

    /**
     * @param  list<Condition>  $path
     */
    private function readMethod(ReflectionMethod $method, int $eventPosition, array $path, bool $returned): void
    {
        // Reflections of the same method are equal, but not identical.
        if (in_array($method, $this->reading)) {
            return;
        }

        if ($method->getFileName() === (new ReflectionClass(HasDefaultSubState::class))->getFileName()) {
            $default = self::stateProperty($this->state, 'defaultStateClass');

            if ($default) {
                $this->record($path, $default);
            }

            return;
        }

        $parameter = $method->getParameters()[$eventPosition] ?? null;

        $this->reading[] = $method;
        $this->readStatements(
            $this->parse($method),
            $path,
            new Scope($this->state, $method, $parameter?->name, $returned)
        );
        array_pop($this->reading);
    }

    /**
     * @return array<Stmt>
     */
    private function parse(ReflectionMethod $method): array
    {
        // @pest-mutate-ignore: RemoveStringCast
        $code = (string) file_get_contents((string) $method->getFileName());
        $ast = (new ParserFactory)->createForHostVersion()->parse($code) ?? [];
        // Names are kept as written, so guards read like the code.
        $ast = (new NodeTraverser(new NameResolver(null, ['replaceNodes' => false])))->traverse($ast);
        $line = $method->getStartLine();

        foreach ((new NodeFinder)->findInstanceOf($ast, Stmt\ClassMethod::class) as $node) {
            if ($node->getStartLine() <= $line && $node->getEndLine() >= $line) {
                return $node->stmts ?? [];
            }
        }

        return [];
    }

    /**
     * @param  array<Stmt>  $statements
     * @param  list<Condition>  $path
     */
    private function readStatements(array $statements, array $path, Scope $scope): void
    {
        foreach ($statements as $statement) {
            if ($statement instanceof Stmt\If_) {
                $path = $this->readIf($statement, $path, $scope);
            } elseif ($statement instanceof Stmt\Return_) {
                if ($statement->expr) {
                    $this->readExpression($statement->expr, $path, $scope, $scope->returned);
                }
            } elseif ($statement instanceof Stmt\Expression) {
                $this->readExpression($statement->expr, $path, $scope, false);
            } elseif ($this->mayHandleEvent($statement, $scope)) {
                $this->warn($statement, $scope, 'code within "'.strtolower(str_replace('Stmt_', '', $statement->getType())).'" can\'t be read');
            }
        }
    }

    /**
     * @param  list<Condition>  $path
     * @return list<Condition> The conditions for reaching the code after the statement
     */
    private function readIf(Stmt\If_ $if, array $path, Scope $scope): array
    {
        $after = $path;
        $previous = [];

        foreach (array_filter([$if, ...$if->elseifs, $if->else]) as $branch) {
            $conditions = $previous;

            if (! $branch instanceof Stmt\Else_) {
                $this->readExpression($branch->cond, $this->extend($path, $previous, $scope), $scope, false);
                $conditions[] = $branch->cond;
                $previous[] = new Expr\BooleanNot($branch->cond);
            }

            $this->readStatements($branch->stmts, $this->extend($path, $conditions, $scope), $scope);

            $last = end($branch->stmts);

            if ($last instanceof Stmt\Return_ || ($last instanceof Stmt\Expression && $last->expr instanceof Expr\Throw_)) {
                $after = $this->extend($after, [new Expr\BooleanNot($this->all($conditions))], $scope);
            }
        }

        return $after;
    }

    /**
     * @param  list<Condition>  $path
     * @param  bool  $returned  Is the value of the expression returned from the handler?
     */
    private function readExpression(Expr $expr, array $path, Scope $scope, bool $returned): void
    {
        if ($expr instanceof Expr\Match_) {
            $this->readMatch($expr, $path, $scope, $returned);

            return;
        }

        if ($expr instanceof Expr\Ternary && $expr->if) {
            $this->readExpression($expr->if, $this->extend($path, [$expr->cond], $scope), $scope, $returned);
            $this->readExpression($expr->else, $this->extend($path, [new Expr\BooleanNot($expr->cond)], $scope), $scope, $returned);

            return;
        }

        $alternatives = match (true) {
            $expr instanceof Expr\Ternary => [$expr->cond, $expr->else],
            $expr instanceof Expr\BinaryOp\Coalesce,
            $expr instanceof Expr\BinaryOp\BooleanOr,
            $expr instanceof Expr\BinaryOp\LogicalOr => [$expr->left, $expr->right],
            default => [],
        };

        if ($alternatives) {
            foreach ($alternatives as $alternative) {
                $this->readExpression($alternative, $path, $scope, $returned);
            }

            return;
        }

        if ($this->readCall($expr, $path, $scope, $returned)) {
            return;
        }

        if ($returned && $this->internal) {
            $this->record($this->extend($path, [$expr], $scope), null);

            return;
        }

        $before = [$this->transitions, $this->warnings];
        $this->readChildren($expr, $path, $scope);
        $foundNothing = $before === [$this->transitions, $this->warnings];

        if ($returned && $foundNothing && ! $expr instanceof Expr\Variable && ! $expr instanceof Expr\ConstFetch) {
            $this->warn($expr, $scope, 'returned value "'.$this->print($expr).'" can\'t be read');
        }
    }

    /**
     * @param  list<Condition>  $path
     */
    private function readMatch(Expr\Match_ $match, array $path, Scope $scope, bool $returned): void
    {
        $previous = [];
        $default = null;

        foreach ($match->arms as $arm) {
            if (! $arm->conds) {
                $default = $arm;

                continue;
            }

            $condition = $this->any(array_map(
                fn (Expr $value) => $this->matchCondition($match->cond, $value, $scope),
                $arm->conds
            ));
            $this->readExpression($arm->body, $this->extend($path, [...$previous, $condition], $scope), $scope, $returned);
            $previous[] = new Expr\BooleanNot($condition);
        }

        if ($default) {
            $this->readExpression($default->body, $this->extend($path, $previous, $scope), $scope, $returned);
        }
    }

    /**
     * The condition for an arm of match (true), match ($event::class) or match on any other value.
     */
    private function matchCondition(Expr $subject, Expr $value, Scope $scope): Expr
    {
        if ($this->isConstant($subject, 'true')) {
            return $value;
        }

        $object = $this->classOf($subject);
        $class = $this->classOf($value);

        if ($object instanceof Expr && $scope->isEvent($object) && $class instanceof Node\Name) {
            return new Expr\Instanceof_($object, $class);
        }

        return new Expr\BinaryOp\Identical($subject, $value);
    }

    /**
     * Read an expression that makes a transition, or passes the event on to another method.
     *
     * @param  list<Condition>  $path
     * @return bool Whether it was such an expression
     */
    private function readCall(Expr $expr, array $path, Scope $scope, bool $returned): bool
    {
        // Used for returning a final state without a transition.
        if ($returned && $expr instanceof Expr\New_ && $expr->class instanceof Node\Name) {
            $class = $scope->className($expr->class);

            if (is_a($class, State::class, true)) {
                $this->record($path, $class);

                return true;
            }
        }

        if (
            ! ($expr instanceof Expr\MethodCall || $expr instanceof Expr\StaticCall)
            || ! $expr->name instanceof Node\Identifier
            || $expr->isFirstClassCallable()
        ) {
            return false;
        }

        $name = $expr->name->toString();

        if ($expr instanceof Expr\StaticCall) {
            $class = $expr->class instanceof Node\Name ? $scope->className($expr->class) : null;
        } else {
            $class = $expr->var instanceof Expr\Variable && $expr->var->name === 'this' ? $this->state : null;
        }

        if (! $class || ! is_a($this->state, $class, true)) {
            return false;
        }

        if ($name === 'transitionToSelf') {
            $this->record($path, $this->state, self::stateProperty($this->state, 'superStateClass'));

            return true;
        }

        if ($name === 'transitionToState') {
            $this->readTransition($expr, $path, $scope);

            return true;
        }

        foreach ($expr->getArgs() as $position => $argument) {
            if ($scope->isEvent($argument->value) && method_exists($class, $name)) {
                $this->readMethod(new ReflectionMethod($class, $name), $position, $path, $returned);

                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<Condition>  $path
     */
    private function readTransition(Expr\MethodCall|Expr\StaticCall $call, array $path, Scope $scope): void
    {
        $states = [];

        foreach ($call->getArgs() as $position => $argument) {
            $name = $argument->name?->toString() ?? ['event', 'to', 'via'][$position];

            if ($name === 'event' || $this->isConstant($argument->value, 'null')) {
                continue;
            }

            $states[$name] = $this->stateClass($argument->value, $scope);

            if (! $states[$name]) {
                $this->warn($call, $scope, '"'.$name.'" state "'.$this->print($argument->value).'" can\'t be determined');
            }
        }

        if ($states['to'] ?? null) {
            $this->record($path, $states['to'], $states['via'] ?? null);
        }
    }

    private function isConstant(Expr $expr, string $name): bool
    {
        return $expr instanceof Expr\ConstFetch && $expr->name->toLowerString() === $name;
    }

    /**
     * @return class-string<State>|null
     */
    private function stateClass(Expr $expr, Scope $scope): ?string
    {
        if ($expr instanceof Expr\StaticPropertyFetch && $expr->class instanceof Node\Name && $expr->name instanceof Node\Identifier) {
            return self::stateProperty($scope->className($expr->class), $expr->name->toString());
        }

        $name = $this->classOf($expr);
        $class = $name instanceof Node\Name ? $scope->className($name) : null;

        return $class && is_a($class, State::class, true) ? $class : null;
    }

    /**
     * What stands before ::class, or null for any other expression.
     */
    private function classOf(Expr $expr): Node\Name|Expr|null
    {
        return $expr instanceof Expr\ClassConstFetch
            && $expr->name instanceof Node\Identifier
            && $expr->name->toLowerString() === 'class' ? $expr->class : null;
    }

    /**
     * @param  list<Condition>  $path
     */
    private function readChildren(Node $node, array $path, Scope $scope): void
    {
        foreach ($node->getSubNodeNames() as $name) {
            foreach (is_array($node->$name) ? $node->$name : [$node->$name] as $child) {
                if ($child instanceof Expr\Closure || $child instanceof Expr\ArrowFunction) {
                    if ($this->containsTransition($child)) {
                        $this->warn($child, $scope, 'transition within a closure can\'t be read');
                    }
                } elseif ($child instanceof Expr) {
                    $this->readExpression($child, $path, $scope, false);
                } elseif ($child instanceof Node) {
                    $this->readChildren($child, $path, $scope);
                }
            }
        }
    }

    private function mayHandleEvent(Stmt $statement, Scope $scope): bool
    {
        return $this->containsTransition($statement)
            || ($scope->returned && (new NodeFinder)->findFirstInstanceOf($statement, Stmt\Return_::class) !== null);
    }

    private function containsTransition(Node $node): bool
    {
        return (new NodeFinder)->findFirst($node, fn (Node $node) => $node instanceof Expr\MethodCall
            && $node->name instanceof Node\Identifier
            && in_array($node->name->toString(), ['transitionToState', 'transitionToSelf'], true)) !== null;
    }

    /**
     * Record a transition for each class of event that can reach the end of the path.
     *
     * @param  list<Condition>  $path
     * @param  class-string<State>|null  $to
     * @param  class-string<State>|null  $via
     */
    private function record(array $path, ?string $to, ?string $via = null): void
    {
        $events = array_unique(array_merge(...array_map(fn (Condition $condition) => $condition->eventClasses(), $path)));

        foreach ([...$events, null] as $event) {
            $conditions = array_map(fn (Condition $condition) => $condition->given($event), $path);

            if (in_array(false, $conditions, true)) {
                continue;
            }

            /** @var class-string|null $event */
            $this->transitions[] = new ChartTransition(
                $this->state,
                $to,
                $event,
                array_values(array_map($this->print(...), array_filter($conditions, is_object(...)))),
                $via
            );
        }
    }

    /**
     * @param  list<Condition>  $path
     * @param  list<Expr>  $conditions
     * @return list<Condition>
     */
    private function extend(array $path, array $conditions, Scope $scope): array
    {
        return [...$path, ...array_map(fn (Expr $condition) => new Condition($condition, $scope), $conditions)];
    }

    /**
     * @param  list<Expr>  $conditions
     */
    private function all(array $conditions): Expr
    {
        return array_reduce(
            $conditions,
            fn (Expr $all, Expr $condition) => new Expr\BinaryOp\BooleanAnd($all, $condition),
            new Expr\ConstFetch(new Node\Name('true'))
        );
    }

    /**
     * @param  array<Expr>  $conditions
     */
    private function any(array $conditions): Expr
    {
        return array_reduce(
            $conditions,
            fn (Expr $any, Expr $condition) => new Expr\BinaryOp\BooleanOr($any, $condition),
            new Expr\ConstFetch(new Node\Name('false'))
        );
    }

    private function print(Expr $expr): string
    {
        return Str::squish((new Printer)->prettyPrintExpr($expr));
    }

    private function warn(Node $node, Scope $scope, string $message): void
    {
        $this->warnings[] = $scope->method->class.'::'.$scope->method->name.'() line '.$node->getStartLine().': '.$message;
    }
}
