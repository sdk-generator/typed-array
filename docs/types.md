# Declaring item types

Declare one protected instance property named `$type` in a subclass of `TypedArray\TypedArray`. Use an ordinary writable property with a native PHP type and no initializer. PHP checks assignments to that property. The collection clears the temporary value after a single write or a constructor batch, even when construction fails.

## Nullable values and unions

```php
use TypedArray\TypedArray;

final class Measurements extends TypedArray
{
    protected ?float $type;
}

final class ExternalIds extends TypedArray
{
    protected int|string $type;
}

$readings = new Measurements([1.5, null, 2]);
$ids = new ExternalIds([42, '042']);
$ids->append('vendor-7');

echo json_encode($ids, JSON_THROW_ON_ERROR); // [42,"042","vendor-7"]
```

- `?float` accepts `null`. A missing key and a key holding `null` are distinct. Use `array_key_exists()` on `getArrayCopy()` to tell them apart.
- PHP accepts `int` for a `float` property. The collection stores the original value, so the last reading above remains the integer `2`.
- `int|string` accepts both types and preserves the difference between `42` and `'042'`. A numeric string on its own fails an `int` declaration, even when the calling script permits scalar coercion.
- `array` checks each value is an array. It says nothing about the values inside that array.

## Optional typing

```php
use TypedArray\TypedArray;

final class Values extends TypedArray {}

$values = new Values(['type' => 'example', 42 => null]);
$values[] = false;
$values->append(new stdClass());
```

Omit `$type` to accept any value without creating a dynamic property. An explicit `protected mixed $type;` also accepts every value. An array key named `type` is just a key.

## PHP type support

Use syntax supported by your minimum PHP version. PHP 8.0 supports unions, nullable types, `mixed` and `iterable`. A class or interface declaration accepts matching instances, including subclasses and implementations. PHP property types cannot express `callable` or `resource`. Use `Closure` when you specifically need closures.

See [typed objects](custom-types.md), [checked operations](compatibility.md) and [migration from 1.x](migration.md).
