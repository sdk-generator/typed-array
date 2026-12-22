<?php

declare(strict_types=1);

namespace TypedArray\Tests;

use ArrayIterator;
use ArrayObject;
use PHPUnit\Framework\TestCase;
use TypeError;
use TypedArray\IntegerArray;
use TypedArray\StringArray;
use TypedArray\TypedArray;

final class FixtureLabelledArray extends TypedArray
{
    public string $label = '';

    protected int|string $type;
}

final class FixtureSerializationIterator extends ArrayIterator {}

final class SerializationTest extends TestCase
{
    public function testJsonPreservesListsAndAssociativeKeys(): void
    {
        $indexed = new IntegerArray([1, 2, 3]);
        $keyed = new StringArray(['first' => 'one', 'second' => 'two']);

        self::assertSame('[1,2,3]', json_encode($indexed, JSON_THROW_ON_ERROR));
        self::assertSame('{"first":"one","second":"two"}', json_encode($keyed, JSON_THROW_ON_ERROR));
    }

    public function testJsonPreservesNumericKeysAfterUnset(): void
    {
        $phones = new IntegerArray([101, 102, 103]);
        unset($phones[1]);

        self::assertSame([0 => 101, 2 => 103], $phones->jsonSerialize());
        self::assertSame('{"0":101,"2":103}', json_encode($phones, JSON_THROW_ON_ERROR));
    }

    public function testRoundTripPreservesValuesStateAndUnionChecks(): void
    {
        $original = new FixtureLabelledArray(['answer' => 42, 'id' => 'external']);
        $original->label = 'saved';
        $original->setFlags(ArrayObject::STD_PROP_LIST);
        $original->setIteratorClass(FixtureSerializationIterator::class);

        $restored = unserialize(serialize($original));
        self::assertInstanceOf(FixtureLabelledArray::class, $restored);
        self::assertSame($original->getArrayCopy(), $restored->getArrayCopy());
        self::assertSame('saved', $restored->label);
        self::assertSame(ArrayObject::STD_PROP_LIST, $restored->getFlags());
        self::assertSame(FixtureSerializationIterator::class, $restored->getIteratorClass());

        $restored[] = 7;
        self::assertSame(7, $restored[0]);
        $this->expectException(TypeError::class);
        $restored[] = false;
    }

    public function testCastingToStringReturnsTheCollectionClass(): void
    {
        self::assertSame(IntegerArray::class, (string) new IntegerArray([1]));
    }
}
