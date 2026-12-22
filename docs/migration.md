# Moving from TypedArray 1.x to 2.0

This guide covers the 2.0 development branch. Keep consumers on their compatible 1.x release until their collection classes and call sites have been migrated. The Composer package name `sdk-generator/typed-array` and the `TypedArray\` namespace stay the same.

## 1. Replace string declarations

**Migrate every subclass first.** A 1.x declaration such as `protected string $expected_type = 'int|string';` has no effect in 2.0. Without `$type` the collection accepts all values.

```php
use TypedArray\TypedArray;

final class IdArray extends TypedArray
{
    protected int|string $type;
}

$ids = new IdArray([7, 'external']);
```

Use native names such as `int`, `float` and `bool`. Declare `?int` to accept either an integer or `null`. Replace `User::class` as a string declaration with `protected User $type;`. See [custom types](custom-types.md).

## 2. Update construction and reads

| In 1.x | In 2.0 |
| --- | --- |
| `TypedArray::of()` or `GenericArray` | Name the collection class and call its constructor. Select between known classes in the caller when the type varies. |
| `SomeArray::trusted($values)` | Use `new SomeArray($values)`. The constructor checks the batch. |
| `FloatArray` | Use `DoubleArray`. PHP accepts integers for a float property and input values retain their original types. |
| `ResourceArray` or a `callable` declaration | PHP has no equivalent property type. Check resources in the caller. Use `Closure` only if closures cover your callable inputs. |
| `toArray()` | Call `getArrayCopy()`. |
| `isEmpty()`, `first()`, `last()` | Use `count()` or the first and last keys of a nonempty array copy. |
| `filter()`, `map()` | Use PHP array functions on a copy. Construct a new typed collection if the output has a known type. |
| `getExpectedType()` and `accepts()` | Declare the type on the class. Where needed, handle `TypeError` at the write boundary. |
| `validateContents()` | Reconstruct the collection from its current values to check the types again. Apply any additional rules separately. |

Replace `$counts->exchangeArray($values)` with `$counts->exchangeArray(new IntegerArray($values))` when `$counts` is an `IntegerArray` and `$values` is a native array. A replacement must have the same concrete class as the receiver. The parameter is named `$input` in 2.0.

```php
use TypedArray\IntegerArray;

$counts = new IntegerArray(['open' => 2, 'closed' => 0]);
$nonzero = new IntegerArray(array_filter(
    $counts->getArrayCopy(),
    static fn (int $count): bool => $count !== 0
));

echo json_encode($nonzero, JSON_THROW_ON_ERROR); // {"open":2}
```

## 3. Move value rules to the application

2.0 checks item types only. Remove `$item_rules` and `$array_rules` after moving those checks into the code that owns them. Replace handlers for `RuleViolation` with the appropriate domain error handling. A string such as `'not-an-email'` is a valid string. See [migrating rules](rules.md).

## 4. Check consumers

Run each consumer's tests with the local package. Include a rejected item, a failed batch replacement and serialization with named keys. Check any use of iterators, references or native serialization against the [storage contract](compatibility.md). Keep generated clients that still require 1.x on that version until their source templates and runtime are updated.

[Published 1.5.0 documentation](https://github.com/sdk-generator/typed-array/tree/1.5.0/docs)
