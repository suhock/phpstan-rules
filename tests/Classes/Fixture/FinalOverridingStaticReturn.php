<?php

/*
 * Copyright (c) 2026 Matthew Suhocki. All rights reserved.
 *
 * This software is licensed under the terms of the MIT License <https://opensource.org/licenses/MIT>.
 * The above copyright notice and this notice shall be included in all copies or substantial portions of this software.
 */

declare(strict_types=1);

namespace Suhock\PHPStan\Rules\Classes\Fixture;

final class FinalOverridingStaticReturn extends StaticReturningParent implements StaticReturningInterface
{
    public function make(): static
    {
        return $this;
    }

    public function build(): static
    {
        return $this;
    }

    public function copy(): static
    {
        return $this;
    }

    public function own(): static
    {
        return $this;
    }
}
