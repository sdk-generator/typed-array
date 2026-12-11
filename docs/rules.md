# Rules besides the type

These examples use the 1.5.0 candidate checkout. For the published 1.4.1 type-only API, see [type declarations](types.md).

`$expected_type` says what kind of value a collection holds. `$item_rules` and `$array_rules` say which values of that kind are allowed, using JSON Schema constraints.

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

$tags = new TagsArray(['php', 'typed-array']);
$floors = new FloorArray([0, 3]);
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
- `multipleOf` compares the shortest round-trip decimal representations of floats. For example, `0.3` is a multiple of `0.1`. Numeric rule arguments must be finite.

## Collection rules

| Rule | Argument | Passes when |
| --- | --- | --- |
| `minItems` | integer ≥ 0 | the collection has at least that many items |
| `maxItems` | integer ≥ 0 | the collection has at most that many items |
| `uniqueItems` | `true` or `false` | with `true`, no two items are equal |

For `uniqueItems`, JSON numbers compare by numeric value, including `1` and `1.0`. Distinct integers remain distinct at 64-bit limits. JSON array item order matters. JSON object members can appear in any order. The same rules apply to nested values.

## When rules are checked

The operation determines which values are checked.

| Operation | Checked |
| --- | --- |
| `new TagsArray([...])` | every item, then the collection |
| `$tags[] = 'x'`, `$tags->append('x')`, `$tags['k'] = 'x'` | the new item, and the collection as it would be (`maxItems` counts the new item; replacing an item does not) |
| `unset($tags['k'])` | `minItems` when the key exists |
| `exchangeArray()`, `filter()`, `unserialize()` | every item, then the collection |
| `TagsArray::trusted([...])` | the subclass has a default type declaration |
| `$tags->validateContents()` | current item types, item rules and collection rules |

As with the type, writes through an SPL iterator or `foreach` by reference are not checked; see [compatibility](compatibility.md).

## Errors

- A value of the wrong type throws `TypeError`, as before.
- A value of the right type that breaks a rule throws `TypedArray\RuleViolation`, which extends `ValueError`.

```php
try {
    $tags[] = 'Not A Tag';
} catch (\TypedArray\RuleViolation $violation) {
    echo $violation->getMessage();
    // Incorrect array item. Must satisfy pattern '^[a-z-]+$': 'Not A Tag' given.
}
```

- Each checked construction validates its rule declarations. An unsupported name such as `'maxLenght'` or an invalid argument throws `LogicException`.

## Trusted builds

Use `trusted()` when the caller has already checked the values and the applicable rules. It constructs the subclass directly from the items and skips its constructor. Declare `$expected_type` and any rules as class property defaults. A subclass that only receives its type in the constructor, including `GenericArray`, raises `LogicException` during a trusted build.

```php
// This fixture represents tags already checked by the caller.
$checkedTags = ['php', 'typed-array'];
$tags = TagsArray::trusted($checkedTags);
$tags->append('arrays');
$tags->validateContents();
```

Explicit writes continue to check their inputs. Call `validateContents()` to check the full stored collection on demand, including any items read tolerantly by a decoder. It checks the current values without rewriting the collection and throws the same errors as checked construction. `accepts()` remains a predicate for the declared item type.
