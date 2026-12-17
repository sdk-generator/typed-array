# Storage and type checks in 2.0

TypedArray is a mutable `ArrayObject`. It supports PHP 8.0 and later. The item declaration belongs to the collection class. A caller's `strict_types` setting does not change it.

## Checked operations

| Operation | What happens |
| --- | --- |
| `new IdArray($items)` | Checks each value before installing the array. |
| `$ids[] = $value`, `$ids[$key] = $value`, `offsetSet()` | Checks the new value before changing storage. |
| `append()` | Inherited from `ArrayObject`. It delegates to `offsetSet()`, so the value is checked once. |
| `exchangeArray($items)` | Checks the incoming batch first. On success it replaces the contents and returns the previous items. |
| `unset($ids[$key])` | Removes the entry. No minimum size is enforced. |

A type mismatch throws `TypeError`. Failed replacements keep the old contents. The temporary property releases the last checked item even if an exception interrupts the batch. A collection without a declared `$type` accepts any value.

Use arrays as input to `exchangeArray()`. Passing an object can leave the collection backed by that same mutable object. PHP 8.6 deprecates object-backed storage. The inherited `ARRAY_AS_PROPS` flag is unsupported. Use `$ids['name']` for a named entry.

## JSON and keys

```php
use TypedArray\StringArray;

$colors = new StringArray(['red', 'green', 'blue']);
unset($colors[1]);

echo json_encode($colors, JSON_THROW_ON_ERROR);                       // {"0":"red","2":"blue"}
echo json_encode(array_values($colors->getArrayCopy()), JSON_THROW_ON_ERROR); // ["red","blue"]
```

With the default flags, `json_encode()` preserves PHP array keys. To send a JSON list after removing entries, reindex a copy with `array_values()`. A string cast returns the collection's class name.

## Paths that bypass the check

SPL exposes storage directly in several places. A writable iterator, an external `ArrayIterator`, a reference in the original array or a `foreach` loop by reference can change a value without calling `offsetSet()`. Restoring a native serialized object can also bypass construction.

```php
use TypedArray\IntegerArray;

$numbers = new IntegerArray([1]);
$numbers->getIterator()[0] = 'text'; // Bypasses offsetSet().
echo $numbers[0];                    // text
```

Prefer direct writes to the collection. When receiving a collection that may have been modified through one of these paths, construct a new instance from its current values to check them again. `getArrayCopy()` copies the array structure. Nested objects and existing references may still be shared.

See [item declarations](types.md) and [migration from 1.x](migration.md).
