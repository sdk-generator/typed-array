<?php

declare(strict_types=1);

namespace TypedArray;

abstract class TypedCollection extends TypedArray
{
    /**
     * @param mixed[]|null $prepared
     * @return list<mixed>
     */
    public function jsonSerialize(?array $prepared = null): array
    {
        return \array_values($prepared ?? (array) $this);
    }
}
