# PHP Typed Array

[![CI](https://github.com/sdk-generator/typed-array/actions/workflows/ci.yml/badge.svg?branch=develop)](https://github.com/sdk-generator/typed-array/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/sdk-generator/typed-array)](https://packagist.org/packages/sdk-generator/typed-array)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)


ArrayObject-based typed collections for PHP 8+, validating construction and explicit writes. Native SPL iterator writes and `foreach` by reference can change the stored type without validation; see the [runtime validation contract](docs/compatibility.md).

## Declaring a type

Extend `TypedArray\TypedArray` and set `$expected_type`, or create one without a subclass:

```php
use TypedArray\{TypedArray, IntegerArray, GenericArray};

class UserArray extends TypedArray { protected string $expected_type = User::class; }

$ids   = new IntegerArray([1, 2]);                // ready-made classes for each basic type
$mixed = new GenericArray('int|string', [1, 'a']);
$users = TypedArray::of(User::class, [$ada]);     // the same, as a factory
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

A collection can also check the values it holds, with the rules of JSON Schema:

```php
use TypedArray\StringArray;

final class TagsArray extends StringArray
{
    protected array $item_rules = ['maxLength' => 50, 'pattern' => '^[a-z-]+$'];
    protected array $array_rules = ['maxItems' => 10, 'uniqueItems' => true];
}

$tags = new TagsArray(['php', 'typed-array']);
$tags[] = 'Not A Tag';   // RuleViolation: Must satisfy pattern '^[a-z-]+$'
```

`$item_rules` takes `minLength`, `maxLength`, `pattern`, `minimum`, `maximum`, `exclusiveMinimum`, `exclusiveMaximum` and `multipleOf`; `$array_rules` takes `minItems`, `maxItems` and `uniqueItems`. They are checked wherever the type is: on construction, `append()`, `$list[] = ...`, `exchangeArray()` and unserialization. A wrong type is still a `TypeError`; a broken rule is a `TypedArray\RuleViolation`, a `ValueError`. Details: [docs/rules.md](docs/rules.md).

## Building from items already checked

When the items have just been built with their exact type (for example by a JSON decoder), checking them again is wasted work. `trusted()` builds the collection without checking; later writes are checked as usual:

```php
$users = UserArray::trusted($decodedUsers);
```

## Installation

### Composer

To install the library, execute the following code:

    composer require sdk-generator/typed-array

### Manual

Download the library from https://github.com/sdk-generator/typed-array

Include all the files from the "installation path/src"

    function autoload($path) {
        $items = glob($path . DIRECTORY_SEPARATOR . "*");
    
        foreach($items as $item) {
            $isPhp = pathinfo($item) ["extension"] === "php";

            if (is_file($item) && $isPhp) {
                require_once $item;
            } elseif (is_dir($item)) {
                autoload($item);
            }
        }
    }
    
    autoload($installation_path . DIRECTORY_SEPARATOR . 'src');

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

A value of the wrong type throws `TypeError`; a value that breaks one of the collection's rules throws `TypedArray\RuleViolation`, which is a `ValueError`. You can handle them as follows:

```php
<?php
try {
    $intArray[] = "Invalid Value";
} catch (TypeError $TypeError) {
    echo "Caught exception: " . $TypeError->getMessage(); // Validation error message
}

try {
    $tags[] = str_repeat('a', 51);
} catch (\TypedArray\RuleViolation $violation) {
    echo $violation->getMessage(); // Incorrect array item. Must satisfy maxLength 50: a string of 51 characters given.
}
```

## License

Released under the [MIT License](LICENSE). Copyright (c) 2024-2026 David Moreno Falero.

## Contributing and maintenance

Contributions and bug reports are welcome. Please read [CONTRIBUTING.md](CONTRIBUTING.md) for the branching workflow, compatibility expectations, and local checks.

The stable Composer package is currently `sdk-generator/typed-array`. The `master` branch and Git version tags are used for stable releases; `develop` is used for ongoing development. Automated PHPUnit tests and continuous integration are configured on `develop`. A manual release workflow is staged on `develop`; production publication requires branch protections, a protected release environment and explicit approval.

## Tests and continuous integration

Install development dependencies and run the PHPUnit suite:

```bash
composer install
composer test
```

The [CI workflow](.github/workflows/ci.yml) validates Composer metadata, checks PHP syntax, and runs PHPUnit on PHP 8.0 through 8.6 for pushes and pull requests targeting `develop` or `master`.

The [KnownLimitationsTest.php](tests/KnownLimitationsTest.php) suite documents the intentionally writable SPL paths with executable tests: `getIterator()`, external `ArrayIterator` wrappers, and `foreach` by reference. The [runtime validation contract](docs/compatibility.md) defines exactly which writes are checked.

## More documentation

- [Typed SDK object collections](docs/custom-types.md)
- [Rules besides the type, and trusted builds](docs/rules.md)
- [Compatibility and type-safety limits](docs/compatibility.md)
- [Maintainer release process](docs/releasing.md)
- [Security policy](SECURITY.md)
- [Changelog](CHANGELOG.md)

Run `composer analyse` for static analysis. CI enforces at least 95% line coverage of the currently included source and generates a downloadable coverage report. The [CI workflow](.github/workflows/ci.yml) reports the authoritative status for each PHP version.
