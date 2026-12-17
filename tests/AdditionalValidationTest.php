<?php

// This caller permits scalar coercion. TypedArray must still check its arguments strictly.
declare(strict_types=0);

namespace TypedArray\Tests;

use PHPUnit\Framework\TestCase;
use TypeError;
use TypedArray\IntegerArray;

final class AdditionalValidationTest extends TestCase
{
    public function testWeakCallerCannotConstructAnIntegerArrayFromStrings(): void
    {
        $this->expectException(TypeError::class);
        new IntegerArray(['10']);
    }

    public function testWeakCallerCannotReplaceAnIntegerWithANumericString(): void
    {
        $value = 7;
        $items = new IntegerArray([&$value]);

        try {
            $items[0] = '10';
            self::fail('A numeric string must fail strict integer typing.');
        } catch (TypeError) {
            self::assertSame(7, $value);
            self::assertSame([7], $items->getArrayCopy());
        }
    }
}
