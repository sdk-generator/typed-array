# Rules besides the type

`$expected_type` says what kind of value a collection holds. `$item_rules` and `$array_rules` say which values of that kind are allowed, with the names and meaning of JSON Schema, so that a collection can carry the limits an API contract declares.

```php
use TypedArray\IntegerArray;
use TypedArray\StringArray;

final class TagsArray extends StringArray
{
    protected array $item_rules = ['maxLength' => 50, 'pattern' => '^[a-z-]+$'];
    protected array $array_rules = ['maxItems' => 10, 'uniqueItems' => true];
}

final class FloorArray extends IntegerArray
{
    protected array $item_rules = ['minimum' => -250, 'maximum' => 250];
    protected array $array_rules = ['minItems' => 1];
}
```

## Item rules

| Rule | Argument | Applies to | Passes when |
| --- | --- | --- | --- |
| `minLength` | integer ≥ 0 | strings | the string has at least that many characters |
| `maxLength` | integer ≥ 0 | strings | the string has at most that many characters |
| `pattern` | regular expression | strings | the expression matches somewhere in the string |
| `minimum` | number | numbers | the value is ≥ the argument |
| `maximum` | number | numbers | the value is ≤ the argument |
| `exclusiveMinimum` | number | numbers | the value is > the argument |
| `exclusiveMaximum` | number | numbers | the value is < the argument |
| `multipleOf` | number > 0 | numbers | the value divided by the argument is a whole number |

- Lengths count Unicode characters, not bytes, and do not need `mbstring`. A string that is not valid UTF-8 breaks any length rule.
- `pattern` is not anchored, as in JSON Schema: `'[0-9]'` accepts `'a1'`. Write `'^...$'` to match the whole string.
- Each rule applies only to the values it is about and ignores the rest, so a `int|string` collection can have `maxLength` for its strings and `minimum` for its numbers.
- `multipleOf` with floats allows for the rounding error of a double: `0.3` is a multiple of `0.1`.

## Collection rules

| Rule | Argument | Passes when |
| --- | --- | --- |
| `minItems` | integer ≥ 0 | the collection has at least that many items |
| `maxItems` | integer ≥ 0 | the collection has at most that many items |
| `uniqueItems` | `true` or `false` | with `true`, no two items are equal |

For `uniqueItems`, numbers are equal by value (`1` and `1.0`), strings and booleans strictly, and arrays and objects by their contents.

## When rules are checked

Rules are checked wherever the type is:

| Operation | Checked |
| --- | --- |
| `new TagsArray([...])` | every item, then the collection |
| `$tags[] = 'x'`, `$tags->append('x')`, `$tags['k'] = 'x'` | the new item, and the collection as it would be (`maxItems` counts the new item; replacing an item does not) |
| `unset($tags['k'])` | `minItems` |
| `exchangeArray()`, `filter()`, `unserialize()` | every item, then the collection |
| `TagsArray::trusted([...])` | nothing |

As with the type, writes through an SPL iterator or `foreach` by reference are not checked; see [compatibility](compatibility.md).

## Errors

- A value of the wrong type throws `TypeError`, as before.
- A value of the right type that breaks a rule throws `TypedArray\RuleViolation`, which extends `ValueError`:

```php
try {
    $tags[] = 'Not A Tag';
} catch (\TypedArray\RuleViolation $violation) {
    echo $violation->getMessage();
    // Incorrect array item. Must satisfy pattern '^[a-z-]+$': 'Not A Tag' given.
}
```

- A rule the library does not know, or a wrong argument, throws `LogicException` the first time the class is used, so that a misspelt `'maxLenght'` cannot silently check nothing.

## Trusted builds

```php
$users = UserArray::trusted($decodedUsers);
```

`trusted()` builds the collection without checking the type or the rules of the items, for items that have already been checked, such as those a JSON decoder has just built with their exact type. It returns an instance of the class it is called on. Everything written afterwards is checked as usual.

It does not run the constructor, so the class must declare its type in `$expected_type`, as the library's own classes and any `extends TypedArray` subclass do. `GenericArray`, which receives its type in the constructor, refuses `trusted()` with a `LogicException`.
