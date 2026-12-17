<?php

declare(strict_types=1);

namespace TypedArray\Tests;

use PHPUnit\Framework\TestCase;
use TypedArray\DoubleArray;
use TypedArray\ObjectArray;
use TypedArray\TypedArray;

final class OptionalTypeTest extends TestCase
{
    public function testOmittingTypeAcceptsAnyValueWithoutCreatingAProperty(): void
    {
        $items = new class(['type' => 2, 42 => null]) extends TypedArray {};
        $object = new \stdClass();
        $items[] = 'text';
        $items->append($object);
        $items['last'] = false;

        self::assertSame(
            ['type' => 2, 42 => null, 43 => 'text', 44 => $object, 'last' => false],
            $items->getArrayCopy()
        );
        self::assertFalse(property_exists($items, 'type'));
    }

    public function testUntypedExchangeKeepsMixedValuesWithoutCreatingAProperty(): void
    {
        $items = new class extends TypedArray {};
        $values = ['type' => null, 2 => new \stdClass(), 'last' => false];
        self::assertSame([], $items->exchangeArray($values));
        self::assertSame($values, $items->getArrayCopy());
        self::assertFalse(property_exists($items, 'type'));
    }

    public function testCheckingDoesNotKeepObjectsAlive(): void
    {
        $object = new \stdClass();
        $reference = \WeakReference::create($object);
        $items = new \TypedArray\ObjectArray([$object]);
        unset($items[0], $object);
        self::assertNull($reference->get());

        $object = new \stdClass();
        $reference = \WeakReference::create($object);
        $items->append($object);
        unset($items[1], $object);
        self::assertNull($reference->get());
    }

    public function testFailedBatchReleasesThePreviousItem(): void
    {
        $original = ['saved' => new \stdClass()];
        $items = new ObjectArray($original);

        foreach (['exchangeArray', '__construct'] as $method) {
            $object = new \stdClass();
            $reference = \WeakReference::create($object);
            try {
                $items->$method([$object, false]);
                self::fail("Expected $method to reject the batch.");
            } catch (\TypeError $error) {
                unset($error, $object);
                self::assertSame($original, $items->getArrayCopy(), $method);
                self::assertNull($reference->get(), $method);
            }
        }
    }

    public function testDoubleArrayPreservesTheInputOnEveryWrite(): void
    {
        $items = new DoubleArray([1, 2.5]);
        $items[] = 1;
        $items->append(1);
        $items['last'] = 1;

        self::assertSame([1, 2.5, 1, 1, 'last' => 1], $items->getArrayCopy());
    }

    public function testMixedPreservesValuesWithoutCoercion(): void
    {
        $values = [null, 1, '1', false, 1.5, [], new \stdClass()];
        $items = new class($values) extends TypedArray {
            protected mixed $type;
        };

        self::assertSame($values, $items->getArrayCopy());
    }

    public function testIterableAndClosureAcceptNativeValues(): void
    {
        $values = [[], new \ArrayIterator(), static fn () => 1];
        $items = new class($values) extends TypedArray {
            protected iterable|\Closure $type;
        };

        self::assertSame($values, $items->getArrayCopy());
        $this->expectException(\TypeError::class);
        $items[] = 'strlen';
    }
}
