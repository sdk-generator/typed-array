# TypedArray for PHP

Declare the value type once and use `[]`, string or integer keys and `foreach` as usual. PHP throws a `TypeError` if an incompatible value reaches the constructor, a direct assignment or `append()`.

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

To try 2.0 in a separate project, install the development branch.

```bash
composer require sdk-generator/typed-array:dev-release/2.0.0
```

Load `vendor/autoload.php` before running the examples. If you already have this checkout, run `composer install` in it to include the development tools. See [Packagist](https://packagist.org/packages/sdk-generator/typed-array) for available releases.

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

## Which writes are checked?

TypedArray extends `ArrayObject`. Use direct assignments such as `$counts['open'] = $counts['open'] + 1` when you need the type check. In-place `++` and `--`, references and writable iterators can bypass it. See [storage and type checks](docs/compatibility.md#paths-that-bypass-the-check) for examples.

Use `getArrayCopy()` with functions that take a PHP array.

## Performance

On PHP 8.4.28 with OPcache enabled, the 2.0 development build took **34.5% less time** than 1.5.0 to write 100 existing objects by index in warm code.

| Warm operation | 1.0.2 | 1.5.0 | 2.0 development |
| --- | ---: | ---: | ---: |
| Write 100 existing objects by index | 8.40 µs | 8.75 µs | 5.66 µs |
| Write 100 integers with `[]` | 6.57 µs | 8.68 µs | 4.96 µs |
| Construct from 100 integers | 2.82 µs | 0.48 µs | 0.73 µs |

If you already have the 100 integers in an array, passing them to the 2.0 constructor is faster than adding them one at a time. The 1.5.0 constructor still wins on this batch.

See [cold and warm timings, peak memory and JSON results](docs/performance.md) for the full comparison and method.

[Changelog](CHANGELOG.md) · [Contributing](https://github.com/sdk-generator/typed-array/blob/master/CONTRIBUTING.md) · [MIT license](LICENSE)
