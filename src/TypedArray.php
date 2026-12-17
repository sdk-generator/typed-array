<?php

declare(strict_types=1);

namespace TypedArray;

use ArrayObject;
use JsonSerializable;

/** @extends ArrayObject<array-key, mixed> */
abstract class TypedArray extends ArrayObject implements JsonSerializable
{
    /** @param mixed[] $items */
    public function __construct(array $items = [])
    {
        if ($items) {
            $this->checkItems($items);
        }

        parent::__construct($items);
    }

    public function offsetSet(mixed $key, mixed $value): void
    {
        if (\property_exists($this, 'type')) {
            $this->type = $value;
            unset($this->type);
        }

        parent::offsetSet($key, $value);
    }

    /** @return mixed[] */
    public function exchangeArray($input): array
    {
        $this->checkItems(\is_iterable($input) ? $input : \get_object_vars($input));
        return parent::exchangeArray($input);
    }

    /** @param iterable<mixed> $items */
    private function checkItems(iterable $items): void
    {
        if (!\property_exists($this, 'type')) {
            return;
        }

        try {
            foreach ($items as $this->type) {
                // PHP checks the property type on each assignment.
            }
        } finally {
            unset($this->type);
        }
    }

    /** @return mixed[] */
    public function jsonSerialize(): array
    {
        return (array)$this;
    }

    public function __toString(): string
    {
        return static::class;
    }
}
