<?php

/*
 * Copyright (c) 2026 Matthew Suhocki. All rights reserved.
 *
 * This software is licensed under the terms of the MIT License <https://opensource.org/licenses/MIT>.
 * The above copyright notice and this notice shall be included in all copies or substantial portions of this software.
 */

declare(strict_types=1);

namespace Suhock\PHPStan\Rules\Classes;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoStaticReturnTypeInFinalClassRule>
 */
final class NoStaticReturnTypeInFinalClassRuleTest extends RuleTestCase
{
    private bool $allowWhenOverriding = true;

    protected function getRule(): Rule
    {
        return new NoStaticReturnTypeInFinalClassRule($this->allowWhenOverriding);
    }

    public function testRule(): void
    {
        $this->analyse(
            [__DIR__ . '/data/StaticReturnTypeInFinalClass.php'],
            [
                [
                    'Return type "static" of Suhock\PHPStan\Rules\Classes\Data\FinalWithStaticReturn::bad() is '
                    . 'redundant in final class; use "self" instead.',
                    9,
                ],
                [
                    'Return type "static" of Suhock\PHPStan\Rules\Classes\Data\FinalWithStaticReturn::badNullable() is '
                    . 'redundant in final class; use "self" instead.',
                    14,
                ],
                [
                    'Return type "static" of Suhock\PHPStan\Rules\Classes\Data\ExampleEnum::badEnum() is '
                    . 'redundant in final class; use "self" instead.',
                    42,
                ],
            ],
        );
    }

    public function testRule_WhenOverridingInheritedStaticReturn_Allowed(): void
    {
        $this->allowWhenOverriding = true;

        $this->analyse(
            [__DIR__ . '/Fixture/FinalOverridingStaticReturn.php'],
            [
                [
                    'Return type "static" of Suhock\PHPStan\Rules\Classes\Fixture\FinalOverridingStaticReturn::own() is '
                    . 'redundant in final class; use "self" instead.',
                    31,
                ],
            ],
        );
    }

    public function testFlagsInheritedStaticReturnWhenOverridingDisabled(): void
    {
        $this->allowWhenOverriding = false;

        $this->analyse(
            [__DIR__ . '/Fixture/FinalOverridingStaticReturn.php'],
            [
                [
                    'Return type "static" of Suhock\PHPStan\Rules\Classes\Fixture\FinalOverridingStaticReturn::make() is '
                    . 'redundant in final class; use "self" instead.',
                    16,
                ],
                [
                    'Return type "static" of Suhock\PHPStan\Rules\Classes\Fixture\FinalOverridingStaticReturn::build() is '
                    . 'redundant in final class; use "self" instead.',
                    21,
                ],
                [
                    'Return type "static" of Suhock\PHPStan\Rules\Classes\Fixture\FinalOverridingStaticReturn::copy() is '
                    . 'redundant in final class; use "self" instead.',
                    26,
                ],
                [
                    'Return type "static" of Suhock\PHPStan\Rules\Classes\Fixture\FinalOverridingStaticReturn::own() is '
                    . 'redundant in final class; use "self" instead.',
                    31,
                ],
            ],
        );
    }
}
