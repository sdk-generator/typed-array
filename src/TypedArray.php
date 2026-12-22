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
        if ($items && \property_exists($this, 'type')) {
            try {
                foreach ($items as $this->type) {
                    // PHP checks the property type on each assignment.
                }
            } finally {
                unset($this->type);
            }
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
        if (!\is_object($input) || $input::class !== static::class) {
            throw new \TypeError('Expected ' . static::class . ', got ' . \get_debug_type($input));
        }

        return parent::exchangeArray((array) $input);
    }

    /** @return mixed[]|object */
    public function jsonSerialize(): array|object
    {
        return (array) $this;
    }

    public function __toString(): string
    {
        return static::class;
    }
}
