<?php

declare(strict_types=1);

namespace Suhock\PHPStan\Rules\Classes\Data;

final class FinalWithStaticReturn
{
    public function bad(): static
    {
        return $this;
    }

    public function badNullable(): ?static
    {
        return $this;
    }

    public function okSelf(): self
    {
        return $this;
    }

    public function okScalar(): int
    {
        return 1;
    }
}

class NonFinalWithStaticReturn
{
    public function allowed(): static
    {
        return $this;
    }
}

enum ExampleEnum: string
{
    case One = 'one';

    public function badEnum(): static
    {
        return $this;
    }
}
