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

## Replace a batch

```php
use TypedArray\StringArray;

$labels = new StringArray(['draft']);
$previous = $labels->exchangeArray(['published', 'archived']);

try {
    $labels->exchangeArray(['pending', 3]);
} catch (TypeError $error) {
    echo implode(', ', $labels->getArrayCopy()); // published, archived
}
```

The constructor and `exchangeArray()` check the batch before installing it. A successful exchange returns the previous items. Single writes through `[]`, keyed assignment, `append()` and `offsetSet()` check the incoming value before it enters the collection.

TypedArray extends `ArrayObject`. Use `getArrayCopy()` with functions that take a PHP array. Writes through references or native iterators can bypass checks. See [storage, JSON and limitations](docs/compatibility.md).

[Changelog](CHANGELOG.md) · [Contributing](CONTRIBUTING.md) · [MIT license](LICENSE)
