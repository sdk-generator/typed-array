<?php

declare(strict_types=1);

namespace TypedArray\Tests;

use PHPUnit\Framework\TestCase;
use stdClass;
use TypeError;
use TypedArray\ArrayArray;
use TypedArray\BooleanArray;
use TypedArray\DoubleArray;
use TypedArray\IntegerArray;
use TypedArray\ObjectArray;
use TypedArray\StringArray;
use TypedArray\TypedArray;

class FixtureUser {}
final class FixtureAdminUser extends FixtureUser {}

final class FixtureUserArray extends TypedArray
{
    protected FixtureUser $type;
}

final class TypedArrayTest extends TestCase
{
    public function testExchangeReturnsPreviousItemsAndKeepsTypeChecks(): void
    {
        $numbers = new IntegerArray([1]);
        $replacement = new IntegerArray(['new' => 2, 8 => 3]);
        self::assertSame([1], $numbers->exchangeArray($replacement));

        $replacement['new'] = 4;
        self::assertSame(['new' => 2, 8 => 3], $numbers->getArrayCopy());

        $this->expectException(TypeError::class);
        $numbers->append('wrong');
    }

    public function testExchangeRejectsAnythingExceptTheSameConcreteClass(): void
    {
        $items = new IntegerArray([42]);
        $subclass = new class([1]) extends IntegerArray {};

        foreach ([[1, 2], new StringArray(), $subclass, new \ArrayIterator([1]), (object) ['a' => 1]] as $input) {
            self::assertTypeError(static fn () => $items->exchangeArray($input), IntegerArray::class);
            self::assertSame([42], $items->getArrayCopy());
        }
    }

    public function testValidValuesKeepTheirTypeAndIdentity(): void
    {
        $examples = [
            [BooleanArray::class, [true, false]],
            [IntegerArray::class, [10, 20, 0, -12, PHP_INT_MIN, PHP_INT_MAX]],
            [DoubleArray::class, [0.0, -1.5, 2.5]],
            [StringArray::class, ['', 'hello', '42']],
            [ArrayArray::class, [[1], ['key' => 'value']]],
            [ObjectArray::class, [new stdClass(), new FixtureUser()]],
            [FixtureUserArray::class, [new FixtureUser(), new FixtureAdminUser()]],
        ];

        foreach ($examples as [$class, $values]) {
            $indexed = new $class();
            $appended = new $class();
            $keyed = new $class();
            self::assertSame([], $indexed->getArrayCopy(), $class);
            self::assertSame($values, (new $class($values))->getArrayCopy(), $class);

            foreach ($values as $key => $value) {
                $indexed[] = $value;
                $appended->append($value);
                $keyed[$key] = $value;
            }
            self::assertSame($values, $indexed->getArrayCopy(), $class);
            self::assertSame($values, $appended->getArrayCopy(), $class);
            self::assertSame($values, $keyed->getArrayCopy(), $class);
        }
    }

    public function testInvalidValuesAreRejectedBeforeAnyWrite(): void
    {
        $examples = [
            [BooleanArray::class, false, [1, 'true', null]],
            [IntegerArray::class, 0, ['Hello', '42', 1.0, true, null]],
            [DoubleArray::class, 1.25, ['1.25', false, null]],
            [StringArray::class, '', [7, false, null]],
            [ArrayArray::class, [], ['not an array', new stdClass(), null]],
            [ObjectArray::class, new stdClass(), [[], 42, null]],
            [FixtureUserArray::class, new FixtureUser(), [new stdClass(), 'user', null]],
        ];

        foreach ($examples as [$class, $valid, $invalid]) {
            $items = new $class(['original' => $valid]);
            foreach ($invalid as $bad) {
                self::assertTypeError(static fn () => new $class([$bad, $valid, $valid]));
                self::assertTypeError(static fn () => new $class([$valid, $bad, $valid]));
                self::assertTypeError(static fn () => new $class([$valid, $valid, $bad]));
                self::assertTypeError(static fn () => $items[] = $bad);
                self::assertTypeError(static fn () => $items->append($bad));
                self::assertTypeError(static fn () => $items['original'] = $bad);
                self::assertSame(['original' => $valid], $items->getArrayCopy(), $class);
            }
        }
    }

    public function testKeysIterationReplacementAndRemoval(): void
    {
        $values = ['first' => 1, 42 => 2, -1 => 3, '01' => 4];
        $items = new IntegerArray($values);
        self::assertSame($values, iterator_to_array($items));
        $copy = $items->getArrayCopy();
        $copy[42] = 'external';
        self::assertSame(2, $items[42]);

        $items[42] = 5;
        unset($items[-1]);
        $items[] = 6;
        self::assertSame(['first' => 1, 42 => 5, '01' => 4, 43 => 6], $items->getArrayCopy());
    }

    private static function assertTypeError(callable $write, string $expected = '::$type'): void
    {
        try {
            $write();
            self::fail('Expected PHP to reject the item.');
        } catch (TypeError $error) {
            self::assertStringContainsString($expected, $error->getMessage());
        }
    }
}
