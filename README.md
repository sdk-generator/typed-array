# PHP Typed Array

[![CI](https://github.com/sdk-generator/typed-array/actions/workflows/ci.yml/badge.svg?branch=master)](https://github.com/sdk-generator/typed-array/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/sdk-generator/typed-array)](https://packagist.org/packages/sdk-generator/typed-array)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)


ArrayObject-based typed collections for PHP 8+, validating construction and explicit writes. Native SPL iterator writes and `foreach` by reference can change the stored type without validation; see the [runtime validation contract](docs/compatibility.md).

The type-only examples run on the published 1.4.1 package. The rules and trusted-build examples use the 1.5.0 candidate checkout. [Changelog](CHANGELOG.md)

## Declaring a type

Extend `TypedArray\TypedArray` and set `$expected_type`, or create one without a subclass:

```php
use TypedArray\{TypedArray, IntegerArray, GenericArray};

final class User
{
    public function __construct(public int $id) {}
}

final class UserArray extends TypedArray
{
    protected string $expected_type = User::class;
}

$ids   = new IntegerArray([1, 2]);                // ready-made classes for each basic type
$mixed = new GenericArray('int|string', [1, 'a']);
$users = TypedArray::of(User::class, [new User(1)]);
```

`int|string`, `User|null` and `?int` are accepted, as are `int`, `float`, `bool`, `callable`, `iterable` and `mixed` besides the names `gettype()` uses. Details and the full table: [docs/types.md](docs/types.md).

## Reading and filtering

```php
$ids = new IntegerArray(['a' => 1, 'b' => 2, 'c' => 3]);

$ids->isEmpty();                              // false
$ids->first();                                // 1      (null when empty)
$ids->last();                                 // 3
$ids->filter(fn (int $id) => $id > 1);        // an IntegerArray: ['b' => 2, 'c' => 3]
$ids->map(fn (int $id) => "#$id");            // a plain array: ['a' => '#1', ...]
$ids->toArray();                              // the items as a plain array
$ids->accepts('x');                           // false, never throws
```

`filter()` returns a collection of the same class and type, keys preserved; `map()` returns a plain array because its results need not be of the declared type.

## Rules besides the type

The 1.5.0 candidate lets you declare rules for individual items and for the collection.

```php
use TypedArray\StringArray;

final class TagsArray extends StringArray
{
    protected array $item_rules = ['maxLength' => 50, 'pattern' => '^[a-z-]+$'];
    protected array $array_rules = ['maxItems' => 10, 'uniqueItems' => true];
}

$tags = new TagsArray(['php', 'typed-array']);
$tags->append('arrays');
// $tags[] = 'Not A Tag'; // RuleViolation for the pattern.
```

A wrong type throws `TypeError`. A broken rule throws `TypedArray\RuleViolation`, which extends `ValueError`. Use `validateContents()` to explicitly check the stored items and rules. [Rules and examples](docs/rules.md)

## Building from items already checked

The 1.5.0 candidate provides `trusted()` for an application or decoder that has already checked the item types and applicable rules. Give the subclass a default `$expected_type` and default rules on its properties because this factory skips its constructor and payload checks. With the `TagsArray` above, the following fixture contains only known, valid tags.

```php
$checkedTags = ['php', 'typed-array'];
$tags = TagsArray::trusted($checkedTags);
$tags->append('arrays');
$tags->validateContents();
```

Later explicit writes still run the usual checks. For ordinary input, pass the values to the constructor. [Trusted builds](docs/rules.md#trusted-builds)

## Installation

### Composer

Install the current published package with Composer.

```sh
composer require sdk-generator/typed-array
```

Pin `sdk-generator/typed-array:1.4.1` to reproduce the type-only examples against that release. To try the candidate rules examples, run `composer install` in the candidate checkout and require its `vendor/autoload.php` in the example file.

### Manual

Install a tagged checkout for stable use. If your application uses its own autoloader, map the `TypedArray\` namespace to that checkout's `src/` directory. Load its classes on demand. [Release tags](https://github.com/sdk-generator/typed-array/releases)

## Examples of Usage
Are you sick of typing your arrays with comments that are working in your IDEs, but your code still allows mixed values?

Here are some examples demonstrating how to use the library:

### Define a Custom Typed Array

Here is a simple solution to this problem.

Instead of typing your arrays like:

```php
/* @var int[] */
$my_int_array = [];
```

You can select a default typed array. For example:

```php
<?php
use TypedArray\IntegerArray;

$intArray = new IntegerArray();
$intArray[] = 10; // Valid
$intArray[] = 20; // Valid
// $intArray[] = "Hello"; // This will throw a TypeError
```

Default valid types are:
- TypedArray\ArrayArray 
- TypedArray\BooleanArray
- TypedArray\DoubleArray
- TypedArray\FloatArray (the same as DoubleArray, named as PHP names the type)
- TypedArray\IntegerArray
- TypedArray\ObjectArray
- TypedArray\ResourceArray
- TypedArray\StringArray

## Working With Class Typed Arrays

You can also create a typed array that accepts only objects of a specific class type.

Extend from TypedArray\TypedArray and pass the class::name to the protected property expected type. For example:

```php
<?php
use TypedArray\TypedArray;
use Examples\MyCustomClass; // Assuming this class is defined elsewhere in your project

class MyCustomClassArray extends TypedArray {
    protected string $expected_type = MyCustomClass::class;
}

/* @var MyCustomClass[] */
$objectArray = new MyCustomClassArray();
$object1 = new MyCustomClass();
$object2 = new MyCustomClass();

$objectArray[] = $object1; // Valid
$objectArray[] = $object2; // Valid
// $objectArray[] = new SomeOtherClass(); // This will throw a TypeError
```

Also works with extended classes
```php
<?php

class User
{
    public string $name;
    public string $email;

    public function __construct(string $name, string $email)
    {
        $this->name = $name;
        $this->email = $email;
    }
}

class InvalidClass
{
}

class AdminUser extends User
{
}

class UserArray extends TypedArray
{
    protected string $expected_type = User::class;
}

// Example of usage without keys
$userArray = new UserArray([
    new User('John Doe', 'john@example.com'),
    new User('Jane Smith', 'jane@example.com'),
    new AdminUser('Admin User', 'admin@example.com'),
]);

$userArray[] = new User('Alice Johnson', 'alice@example.com');

// Example of usage with keys
$keyedUserArray = new UserArray([
    'admin' => new AdminUser('Admin User', 'admin@example.com'),
    'editor' => new User('Editor User', 'editor@example.com'),
]);

$keyedUserArray['viewer'] = new User('Viewer User', 'viewer@example.com');

// Example of invalid value
$invalidUserArray = new UserArray([
    'invalid-value', // This will throw a TypeError
    new InvalidClass(), // This will throw a TypeError 
]);
```

### Handle Exceptions

A value with the wrong type throws `TypeError` on every supported version.

```php
$ids = new \TypedArray\IntegerArray([1]);

try {
    $ids[] = 'two';
} catch (TypeError $error) {
    echo $error->getMessage();
}
```

The candidate also reports a broken collection rule with `TypedArray\RuleViolation`. [Handling rule errors](docs/rules.md#errors)

## License

Released under the [MIT License](LICENSE). Copyright (c) 2024-2026 David Moreno Falero.

## Contributing and maintenance

Read [CONTRIBUTING.md](CONTRIBUTING.md) for compatibility expectations and local checks. Stable releases use immutable Git tags from `master`. The manual release workflow verifies the package before creating a tag and a GitHub Release. [Maintainer release process](docs/releasing.md)

## Tests and continuous integration

Install development dependencies and run the PHPUnit suite:

```bash
composer install
composer test
```

The [CI workflow](.github/workflows/ci.yml) validates Composer metadata, checks PHP syntax, and runs PHPUnit on PHP 8.0 through 8.6 for pushes and pull requests targeting `master`.

The [KnownLimitationsTest.php](tests/KnownLimitationsTest.php) suite documents the intentionally writable SPL paths with executable tests: `getIterator()`, external `ArrayIterator` wrappers, and `foreach` by reference. The [runtime validation contract](docs/compatibility.md) defines exactly which writes are checked.

## More documentation

- [Typed SDK object collections](docs/custom-types.md)
- [Rules besides the type, and trusted builds](docs/rules.md)
- [Compatibility and type-safety limits](docs/compatibility.md)
- [Maintainer release process](docs/releasing.md)
- [Security policy](SECURITY.md)
- [Changelog](CHANGELOG.md)

Run `composer analyse` for static analysis. CI enforces at least 95% line coverage of the currently included source and generates a downloadable coverage report. The [CI workflow](.github/workflows/ci.yml) reports the authoritative status for each PHP version.
