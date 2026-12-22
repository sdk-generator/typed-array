<?php

declare(strict_types=1);

namespace TypedArray;

abstract class TypedMap extends TypedArray
{
    /** @param mixed[]|null $prepared */
    public function jsonSerialize(?array $prepared = null): object
    {
        return (object) ($prepared ?? (array) $this);
    }
}
