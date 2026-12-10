<?php

namespace TypedArray;

/**
 * A typed array whose type is given when it is created, for the cases where a subclass is not worth writing:
 *
 *   $ids = new GenericArray('int|string', [1, 'a']);
 *   $users = TypedArray::of(User::class, [$ada]);
 *
 * @template TValue
 * @extends TypedArray<TValue>
 */
final class GenericArray extends TypedArray
{
    /** @param array<array-key, TValue> $items */
    public function __construct(string $type, array $items = [])
    {
        $this->expected_type = $type;
        parent::__construct($items);
    }

    /**
     * Not available: a GenericArray takes its type in the constructor, which a trusted build does not run.
     *
     * @param array<array-key, TValue> $items
     * @return static
     */
    public static function trusted(array $items = []): static
    {
        throw new \LogicException('GenericArray needs its type: use new GenericArray($type, $items), or a subclass that declares $expected_type.');
    }
}
