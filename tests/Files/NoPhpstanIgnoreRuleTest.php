<?php

/*
 * Copyright (c) 2026 Matthew Suhocki. All rights reserved.
 *
 * This software is licensed under the terms of the MIT License <https://opensource.org/licenses/MIT>.
 * The above copyright notice and this notice shall be included in all copies or substantial portions of this software.
 */

declare(strict_types=1);

namespace Suhock\PHPStan\Rules\Files;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * @extends RuleTestCase<NoPhpstanIgnoreRule>
 */
final class NoPhpstanIgnoreRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoPhpstanIgnoreRule(['argument.type']);
    }

    public function testRule(): void
    {
        // "argument.type" is allow-listed, so the annotation on line 9 is permitted (this rule stays silent there).
        // The "No error ..." diagnostics are PHPStan's own unmatched-ignore reporting for the fixture and are
        // asserted alongside this rule's errors.
        $this->analyse(
            [__DIR__ . '/data/PhpstanIgnoreAllowList.php'],
            [
                [
                    'No error with identifier argument.type is reported on line 9.',
                    9,
                ],
                [
                    'No error with identifier missingType.parameter is reported on line 10.',
                    10,
                ],
                [
                    'Suppressing error identifier(s) "missingType.parameter" via "@phpstan-ignore" is not allowed; fix '
                    . 'the error or add to the allowed list.',
                    10,
                ],
                [
                    'Suppressing errors via "@phpstan-ignore-next-line" is not allowed; fix the error or add its '
                    . 'identifier to the allowed list.',
                    11,
                ],
                [
                    'No error to ignore is reported on line 12.',
                    12,
                ],
            ],
        );
    }
}
