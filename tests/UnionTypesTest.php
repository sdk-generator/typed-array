<?php

declare(strict_types=1);

namespace TypedArray\Tests;

use Countable;
use PHPUnit\Framework\TestCase;
use stdClass;
use TypeError;
use TypedArray\TypedArray;

final class IntOrStringArray extends TypedArray
{
    protected int|string $type;
}

final class UnionTypesTest extends TestCase
{
    public function testBothUnionMembersWorkOnEachWritePath(): void
    {
        $items = new IntOrStringArray(['first' => 1, 42 => 'two']);
        $items[] = 'three';
        $items->append(4);
        $items['last'] = '5';

        self::assertSame(
            ['first' => 1, 42 => 'two', 43 => 'three', 44 => 4, 'last' => '5'],
            $items->getArrayCopy()
        );

        $this->expectException(TypeError::class);
        $items['first'] = true;
    }

    public function testUnionRejectsAnInvalidMemberInsideABatch(): void
    {
        $this->expectException(TypeError::class);
        new IntOrStringArray([1, 1.5, 'two']);
    }

    public function testNullableIntegerAcceptsNullButRejectsNumericStrings(): void
    {
        $items = new class([1, null]) extends TypedArray {
            protected ?int $type;
        };
        $items[] = null;
        self::assertSame([1, null, null], $items->getArrayCopy());

        $this->expectException(TypeError::class);
        $items->append('3');
    }

    public function testInterfaceAndScalarUnionKeepsObjectIdentity(): void
    {
        $value = new \ArrayObject([1]);
        $items = new class([$value, 'id']) extends TypedArray {
            protected Countable|string $type;
        };

        self::assertSame([$value, 'id'], $items->getArrayCopy());
        $this->expectException(TypeError::class);
        $items[] = new stdClass();
    }
}
