<?php

/*
 * Copyright (c) 2026 Matthew Suhocki. All rights reserved.
 *
 * This software is licensed under the terms of the MIT License <https://opensource.org/licenses/MIT>.
 * The above copyright notice and this notice shall be included in all copies or substantial portions of this software.
 */

declare(strict_types=1);

namespace Suhock\PHPStan\Rules\Classes;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\StaticType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeTraverser;

use function array_merge;
use function array_values;
use function sprintf;

/**
 * Reports a "static" return type on a method of a class that cannot be extended (a final class, an enum, or an
 * anonymous class). In such a class "static" resolves to the class itself, so "self" is equivalent and states the
 * intent honestly; a "static" return type advertises late static binding the class does not support.
 *
 * When "allowWhenOverriding" is enabled (the default), a method whose "static" return type is inherited from an
 * overridden parent method is not reported: on PHP 8.4 and earlier a "static" return type cannot be narrowed to "self"
 * in an override without a fatal incompatible-declaration error, so "static" is the only valid choice there.
 *
 * @implements Rule<Node\Stmt\ClassMethod>
 */
final class NoStaticReturnTypeInFinalClassRule implements Rule
{
    public function __construct(
        private readonly bool $allowWhenOverriding = true,
    ) {}

    public function getNodeType(): string
    {
        return Node\Stmt\ClassMethod::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->returnType === null || !self::containsStatic($node->returnType)) {
            return [];
        }

        $classReflection = $scope->getClassReflection();

        if ($classReflection === null) {
            return [];
        }

        if (!$classReflection->isFinal() && !$classReflection->isEnum() && !$classReflection->isAnonymous()) {
            return [];
        }

        if ($this->allowWhenOverriding && self::overridesStaticReturn($classReflection, $node->name->toString())) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Return type "static" of %s::%s() is redundant in final class; use "self" instead.',
                $classReflection->getName(),
                $node->name->toString(),
            ))
                ->identifier('suhock.staticReturnTypeInFinalClass')
                ->line($node->returnType->getStartLine())
                ->build(),
        ];
    }

    private static function containsStatic(Node $type): bool
    {
        if ($type instanceof Node\Name) {
            return $type->toLowerString() === 'static';
        }

        if ($type instanceof Node\NullableType) {
            return self::containsStatic($type->type);
        }

        if ($type instanceof Node\UnionType || $type instanceof Node\IntersectionType) {
            foreach ($type->types as $inner) {
                if (self::containsStatic($inner)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Determines whether the named method overrides an ancestor method (in a parent class or interface) that itself
     * declares a native "static" return type.
     */
    private static function overridesStaticReturn(ClassReflection $classReflection, string $methodName): bool
    {
        $ancestors = array_merge($classReflection->getParents(), array_values($classReflection->getInterfaces()));

        foreach ($ancestors as $ancestor) {
            if (!$ancestor->hasNativeMethod($methodName)) {
                continue;
            }

            foreach ($ancestor->getNativeMethod($methodName)->getVariants() as $variant) {
                if (self::returnTypeContainsStatic($variant->getReturnType())) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function returnTypeContainsStatic(Type $type): bool
    {
        $containsStatic = false;

        TypeTraverser::map($type, static function (Type $inner, callable $traverse) use (&$containsStatic): Type {
            if ($inner instanceof StaticType) {
                $containsStatic = true;
            }

            return $traverse($inner);
        });

        return $containsStatic;
    }
}
