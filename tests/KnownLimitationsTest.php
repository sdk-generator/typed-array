<?php

declare(strict_types=1);

namespace TypedArray\Tests;

use ArrayIterator;
use PHPUnit\Framework\TestCase;
use TypeError;
use TypedArray\IntegerArray;

/** Native SPL operations that bypass the collection's explicit write methods. */
final class KnownLimitationsTest extends TestCase
{
    public function testAnInputReferenceCanChangeTheStoredType(): void
    {
        $value = 1;
        $numbers = new IntegerArray([&$value]);
        $value = 'changed';

        self::assertSame('changed', $numbers[0]);
    }

    public function testNativeIteratorBypassesTypeCheckingButDoesNotDisableIt(): void
    {
        $numbers = new IntegerArray([1]);
        $numbers->getIterator()[0] = 'wrong';
        self::assertSame('wrong', $numbers[0]);

        $this->expectException(TypeError::class);
        $numbers[0] = 'also wrong';
    }

    public function testExternalArrayIteratorAllowsNativeWritesWithoutTypeValidation(): void
    {
        $numbers = new IntegerArray([1]);
        // PHP 8.6 deprecates object-backed iterators. Preserve all other diagnostics.
        $previousHandler = null;
        $previousHandler = set_error_handler(
            static function (int $severity, string $message, string $file, int $line) use (&$previousHandler): bool {
                if (
                    $severity === E_DEPRECATED
                    && $message === 'ArrayIterator::__construct(): Using an object as a backing array for ArrayIterator is deprecated, as it allows violating class constraints and invariants'
                ) {
                    return true;
                }

                return $previousHandler !== null
                    ? $previousHandler($severity, $message, $file, $line)
                    : false;
            }
        );
        try {
            $iterator = new ArrayIterator($numbers);
        } finally {
            restore_error_handler();
        }
        $iterator[0] = 'wrong';

        self::assertSame('wrong', $numbers[0]);
    }

    public function testForeachByReferenceAllowsNativeWritesWithoutTypeValidation(): void
    {
        $numbers = new IntegerArray([1]);

        foreach ($numbers as &$value) {
            $value = 'wrong';
        }
        unset($value);

        self::assertSame('wrong', $numbers[0]);
    }

    public function testNativeRestorationBypassesTheConstructorButKeepsWriteChecks(): void
    {
        $payload = (new IntegerArray([1]))->__serialize();
        $payload[1] = ['wrong'];
        $numbers = new IntegerArray();
        $numbers->__unserialize($payload);
        self::assertSame(['wrong'], $numbers->getArrayCopy());

        $this->expectException(TypeError::class);
        $numbers[] = 'also wrong';
    }
}
