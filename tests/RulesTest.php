<?php

declare(strict_types=1);

namespace TypedArray\Tests;

use LogicException;
use PHPUnit\Framework\TestCase;
use TypeError;
use TypedArray\IntegerArray;
use TypedArray\RuleViolation;
use TypedArray\StringArray;
use TypedArray\TypedArray;

final class TagsArray extends StringArray
{
    protected array $item_rules = ['maxLength' => 5, 'pattern' => '^[a-z-]+$'];
    protected array $array_rules = ['maxItems' => 3, 'uniqueItems' => true];
}

final class FloorArray extends IntegerArray
{
    protected array $item_rules = ['minimum' => -250, 'maximum' => 250];
    protected array $array_rules = ['minItems' => 1];
}

/** @extends TypedArray<int|float|string> */
final class MixedRulesArray extends TypedArray
{
    protected string $expected_type = 'int|float|string';
    protected array $item_rules = [
        'minLength' => 2, 'exclusiveMinimum' => 0, 'exclusiveMaximum' => 10, 'multipleOf' => 0.5,
    ];
}

final class ShortArray extends StringArray
{
    protected array $item_rules = ['maxLength' => 5];
}

final class MisspeltRuleArray extends StringArray
{
    protected array $item_rules = ['maxLenght' => 5];
}

final class BadPatternArray extends StringArray
{
    protected array $item_rules = ['pattern' => '(unclosed'];
}

/** @extends TypedArray<object> */
final class UniqueObjectsArray extends TypedArray
{
    protected string $expected_type = 'object';
    protected array $array_rules = ['uniqueItems' => true];
}

final class TenthsArray extends \TypedArray\FloatArray
{
    protected array $item_rules = ['multipleOf' => 0.1];
}

/** @extends TypedArray<callable> */
final class UniqueCallablesArray extends TypedArray
{
    protected string $expected_type = 'object';
    protected array $array_rules = ['uniqueItems' => true];
}

final class RulesTest extends TestCase
{
    public function testMultipleOfAllowsForFloatRounding(): void
    {
        self::assertCount(2, new TenthsArray([0.3, 2.7]));
        $this->expectException(RuleViolation::class);
        new TenthsArray([0.35]);
    }

    public function testInvalidUtf8BreaksLengthRules(): void
    {
        $this->expectException(RuleViolation::class);
        $this->expectExceptionMessage('a string that is not valid UTF-8 given');
        new ShortArray(["\xff"]);
    }

    public function testFilterKeepsTheRules(): void
    {
        $floors = new FloorArray([1, 2]);
        self::assertSame([1 => 2], $floors->filter(fn (int $floor) => $floor > 1)->toArray());
        $this->expectException(RuleViolation::class);
        $floors->filter(fn () => false);
    }

    public function testUnserializableObjectsAreEqualOnlyToThemselves(): void
    {
        $first = fn () => 1;
        self::assertCount(2, new UniqueCallablesArray([$first, fn () => 1]));
        $this->expectException(RuleViolation::class);
        new UniqueCallablesArray([$first, $first]);
    }

    public function testRulesSurviveSerialization(): void
    {
        $tags = unserialize(serialize(new TagsArray(['a'])));
        self::assertInstanceOf(TagsArray::class, $tags);
        $this->expectException(RuleViolation::class);
        $tags[] = 'a';
    }

    public function testItemRulesAreCheckedOnConstruction(): void
    {
        self::assertSame(['a-b', 'cd'], (new TagsArray(['a-b', 'cd']))->toArray());

        $this->expectException(RuleViolation::class);
        $this->expectExceptionMessage('Incorrect array item. Must satisfy maxLength 5: a string of 6 characters given.');
        new TagsArray(['abcdef']);
    }

    public function testPatternIsUnanchoredUnlessTheSchemaAnchorsIt(): void
    {
        $this->expectException(RuleViolation::class);
        $this->expectExceptionMessage("Must satisfy pattern '^[a-z-]+\$': 'Abc' given.");
        new TagsArray(['Abc']);
    }

    public function testLengthCountsCharactersNotBytes(): void
    {
        self::assertCount(1, new ShortArray(['ñañañ']));
        $this->expectException(RuleViolation::class);
        new ShortArray(['ñañañá']);
    }

    public function testWrongTypeIsStillATypeError(): void
    {
        $this->expectException(TypeError::class);
        new TagsArray([1]);
    }

    public function testRuleViolationIsAValueError(): void
    {
        self::assertInstanceOf(\ValueError::class, new RuleViolation());
    }

    public function testItemRulesAreCheckedOnEveryWrite(): void
    {
        $tags = new TagsArray(['a']);
        try {
            $tags[] = 'TOO-LONG';
            self::fail('Expected RuleViolation');
        } catch (RuleViolation) {
            self::assertSame(['a'], $tags->toArray());
        }
        try {
            $tags->append('B');
            self::fail('Expected RuleViolation');
        } catch (RuleViolation) {
            self::assertSame(['a'], $tags->toArray());
        }
        $this->expectException(RuleViolation::class);
        $tags->exchangeArray(['ok', 'NO']);
    }

    public function testMaxItemsCountsTheNewItem(): void
    {
        $tags = new TagsArray(['a', 'b', 'c']);
        $tags[1] = 'x'; // replacing keeps three items
        self::assertSame(['a', 'x', 'c'], $tags->toArray());

        $this->expectException(RuleViolation::class);
        $this->expectExceptionMessage('Incorrect array. Must satisfy maxItems 3: 4 items given.');
        $tags[] = 'd';
    }

    public function testUniqueItems(): void
    {
        $tags = new TagsArray(['a', 'b']);
        $tags[0] = 'a'; // replacing an item by itself is not a repetition
        try {
            new TagsArray(['a', 'a']);
            self::fail('Expected RuleViolation');
        } catch (RuleViolation $e) {
            self::assertSame("Incorrect array. Must satisfy uniqueItems true: the repeated item 'a' given.", $e->getMessage());
        }
        $this->expectException(RuleViolation::class);
        $tags[] = 'b';
    }

    public function testUniqueItemsComparesObjectsByContents(): void
    {
        $first = (object) ['id' => 1];
        self::assertCount(2, new UniqueObjectsArray([$first, (object) ['id' => 2]]));

        $this->expectException(RuleViolation::class);
        $this->expectExceptionMessage('the repeated item stdClass given');
        new UniqueObjectsArray([$first, (object) ['id' => 1]]);
    }

    public function testNumberRules(): void
    {
        self::assertSame([-250, 0, 250], (new FloorArray([-250, 0, 250]))->toArray());

        $this->expectException(RuleViolation::class);
        $this->expectExceptionMessage('Must satisfy maximum 250: 251 given.');
        new FloorArray([251]);
    }

    public function testMinItemsOnConstructionAndRemoval(): void
    {
        $floors = new FloorArray([1, 2]);
        unset($floors[0]);
        self::assertSame([1 => 2], $floors->toArray());
        try {
            unset($floors[1]);
            self::fail('Expected RuleViolation');
        } catch (RuleViolation) {
            self::assertSame([1 => 2], $floors->toArray());
        }
        $this->expectException(RuleViolation::class);
        new FloorArray([]);
    }

    public function testEachRuleAppliesOnlyToTheValuesItIsAbout(): void
    {
        // minLength ignores numbers; the number rules ignore strings.
        $values = new MixedRulesArray(['ab', 0.5, 9.5, 2]);
        self::assertCount(4, $values);

        foreach ([0, 10, 0.3, 'a'] as $bad) {
            try {
                new MixedRulesArray([$bad]);
                self::fail('Expected RuleViolation for ' . var_export($bad, true));
            } catch (RuleViolation) {
                self::assertTrue(true);
            }
        }
    }

    public function testUnknownRuleIsRefusedInsteadOfIgnored(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage("Unknown rule 'maxLenght' in \$item_rules");
        new MisspeltRuleArray([]);
    }

    public function testInvalidPatternIsRefused(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Invalid argument for rule pattern in $item_rules.');
        new BadPatternArray([]);
    }

    public function testTrustedSkipsChecksOnlyWhenBuilding(): void
    {
        $tags = TagsArray::trusted(['NOT CHECKED', 'NOT CHECKED']);
        self::assertInstanceOf(TagsArray::class, $tags);
        self::assertCount(2, $tags);

        $numbers = IntegerArray::trusted([1, 2]);
        self::assertSame([1, 2], $numbers->toArray());

        // Later writes are checked, and the next normal construction checks again.
        try {
            $numbers[] = 'three';
            self::fail('Expected TypeError');
        } catch (TypeError) {
            self::assertCount(2, $numbers);
        }
        $this->expectException(TypeError::class);
        new IntegerArray(['x']);
    }

    public function testTrustedDoesNotRunTheConstructor(): void
    {
        self::assertCount(0, MisspeltRuleArray::trusted([]));
        $this->expectException(\LogicException::class);
        \TypedArray\GenericArray::trusted([1]);
    }
}
