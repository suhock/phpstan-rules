<?php

declare(strict_types=1);

namespace Suhock\PHPStan\Rules\Files\Data;

function allowListExample(): int
{
    $a = 1; // @phpstan-ignore argument.type
    $b = 2; // @phpstan-ignore missingType.parameter
    // @phpstan-ignore-next-line
    $c = 3;

    return $a + $b + $c;
}
