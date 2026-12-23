# Storage and type checks in 2.0

TypedArray is a mutable `ArrayObject`. It supports PHP 8.0 and later. The item declaration belongs to the collection class. A caller's `strict_types` setting does not change it.

## Checked operations

| Operation | What happens |
| --- | --- |
| `new IdArray($items)` | Checks each value before installing the array. |
| `$ids[] = $value`, `$ids[$key] = $value`, `offsetSet()` | Checks the new value before changing storage. |
| `append()` | Inherited from `ArrayObject`. It delegates to `offsetSet()`, so the value is checked once. |
| `exchangeArray($items)` | Requires the exact same collection class. Replaces the contents and returns the previous items as a native array. |
| `unset($ids[$key])` | Removes the entry. No minimum size is enforced. |

A type mismatch throws `TypeError`. Failed replacements keep the old contents. The temporary property releases the last checked item even if an exception interrupts the batch. A collection without a declared `$type` accepts any value.

`exchangeArray()` rejects native arrays, other collection classes and subclasses of the receiving class. It takes the replacement’s array contents without rechecking each item. Later writes to the source collection do not replace entries in the destination. Existing references and nested objects may still be shared. An invalid item introduced through an unchecked path can therefore be transferred. The inherited `ARRAY_AS_PROPS` flag is unsupported. Use `$ids['name']` for a named entry.

## JSON and keys

```php
use TypedArray\TypedCollection;

final class Colors extends TypedCollection
{
    protected string $type;
}

$colors = new Colors(['red', 'green', 'blue']);
unset($colors[1]);

echo json_encode($colors, JSON_THROW_ON_ERROR); // ["red","blue"]
echo $colors[2];                               // blue
```

With the default `json_encode()` flags, each collection chooses its own shape, including when nested.

| Base class | Empty | `[10, 20]` | `[2 => 10]` | `['home' => 10]` |
| --- | --- | --- | --- | --- |
| `TypedArray` | `[]` | `[10,20]` | `{"2":10}` | `{"home":10}` |
| `TypedCollection` | `[]` | `[10,20]` | `[10]` | `[10]` |
| `TypedMap` | `{}` | `{"0":10,"1":20}` | `{"2":10}` | `{"home":10}` |

`TypedCollection` emits values in iteration order. `TypedMap` emits every key as a JSON property name. Indexing, iteration and casting to a PHP array keep the stored keys in both classes. A string cast returns the collection's class name.

If a serializer has already converted nested items, it can pass the resulting array to `$collection->jsonSerialize($prepared)` on `TypedCollection` or `TypedMap`. This applies only the JSON shape. The prepared values are neither stored nor type-checked.

## Paths that bypass the check

### Increment and decrement

PHP can update an `ArrayObject` entry in place when you use `++` or `--`, skipping `offsetSet()`. Both prefix and postfix forms can change the stored type. For example, incrementing a numeric string can turn it into an integer. Incrementing `PHP_INT_MAX` can turn an integer into a float.

```php
use TypedArray\StringArray;

$codes = new StringArray(['9']);
++$codes[0];
var_dump($codes[0]); // int(10)

$codes = new StringArray(['9']);
try {
    $codes[0] = $codes[0] + 1;
} catch (TypeError $error) {
    var_dump($codes[0]); // string(1) "9"
}
```

The second assignment goes through `offsetSet()`. PHP rejects the integer before it replaces the stored string. This distinction also applies to 1.5.0.

### Iterators and references

A writable iterator, an external `ArrayIterator`, a reference in the original array or a `foreach` loop by reference can change a value without calling `offsetSet()`.

```php
use TypedArray\IntegerArray;

$numbers = new IntegerArray([1]);
$numbers->getIterator()[0] = 'text'; // Bypasses offsetSet().
echo $numbers[0];                    // text
```

### Native PHP serialization

In 2.0, PHP can restore an `ArrayObject` from serialized data without running the constructor or checking the stored values. Subsequent direct assignments still use the declared type.

To recheck the current values of a collection after any of these operations, pass its `getArrayCopy()` result to a new instance of the same class. This checks the values at that point in time. Nested objects and existing references may still be shared.

See [item declarations](types.md) and [migration from 1.x](migration.md).
