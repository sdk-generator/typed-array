# TypedArray for PHP

Give a collection a name and declare the type of its values once. Keep the familiar `[]` syntax, string or integer keys and `foreach`. PHP rejects an incompatible value with a `TypeError` at the write that introduced it.

**2.0 development branch · PHP 8.0+ · No third-party runtime dependencies.** For the published 1.x API, see the [1.5.0 README](https://github.com/sdk-generator/typed-array/blob/1.5.0/README.md).

```php
use TypedArray\TypedArray;

final class IdArray extends TypedArray
{
    protected int|string $type;
}

$ids = new IdArray(['local' => 42]);
$ids['remote'] = 'usr_93';

try {
    $ids[] = false;
} catch (TypeError $error) {
    echo json_encode($ids, JSON_THROW_ON_ERROR);
    // {"local":42,"remote":"usr_93"}
}
```

`$type` describes **each value**. Keys follow PHP's array rules. Declare the property without a default. A subclass that omits it accepts any value.

> **Upgrading from 1.x?** Replace `$expected_type` before relying on type checks. A class that declares only the old property will accept any value. See the [migration guide](docs/migration.md).

## Try this branch

From this checkout, run `composer install --no-dev` and load `vendor/autoload.php` in your script. To work on the library, use `composer install` with development dependencies. The [Packagist package](https://packagist.org/packages/sdk-generator/typed-array) has the Composer name `sdk-generator/typed-array`. An unversioned install from Packagist does not select this local checkout.

## Use a built-in collection

```php
use TypedArray\IntegerArray;

$counts = new IntegerArray(['open' => 2]);
$counts['closed'] = 5;

foreach ($counts as $state => $count) {
    echo "$state = $count\n";
}

$total = array_sum($counts->getArrayCopy()); // 7
```

| Collection | Accepted values |
| --- | --- |
| `IntegerArray` | `int` |
| `DoubleArray` | `float` and integers accepted by PHP for a float property |
| `StringArray` | `string` |
| `BooleanArray` | `bool` |
| `ArrayArray` | `array` |
| `ObjectArray` | Any object |

Use a [custom collection](docs/custom-types.md) for a specific class or interface. For nullable values and unions, see [type declarations](docs/types.md).

## Choose the JSON shape

Extend `TypedArray` for PHP's usual JSON encoding. If your API always expects a list or an object, choose the base class that matches its contract.

```php
use TypedArray\{IntegerArray, TypedCollection, TypedMap};

final class Scores extends TypedCollection
{
    protected int $type;
}

final class ScoresById extends TypedMap
{
    protected int $type;
}

echo json_encode(new IntegerArray([2 => 10])); // {"2":10}
echo json_encode(new Scores([2 => 10]));       // [10]
echo json_encode(new ScoresById([10]));        // {"0":10}
```

All three keep the original keys in PHP. An empty `Scores` encodes as `[]` and an empty `ScoresById` as `{}`. See [JSON and keys](docs/compatibility.md#json-and-keys).

## Replace a batch

```php
use TypedArray\StringArray;

$labels = new StringArray(['draft']);
$previous = $labels->exchangeArray(new StringArray(['published', 'archived']));

try {
    $labels->exchangeArray(['pending']); // A native array is rejected.
} catch (TypeError $error) {
    echo implode(', ', $labels->getArrayCopy()); // published, archived
}
```

`exchangeArray()` accepts only another instance of the same concrete class. It preserves keys and returns the previous items as a native array. The constructor checks individual values, so the exchange trusts the replacement without checking them again.

TypedArray extends `ArrayObject`. Use `getArrayCopy()` with functions that take a PHP array. Writes through references or native iterators can bypass checks. See [storage, JSON and limitations](docs/compatibility.md).

[Changelog](CHANGELOG.md) · [Contributing](CONTRIBUTING.md) · [MIT license](LICENSE)
