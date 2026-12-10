<?php

namespace TypedArray;

use ArrayObject;
use JsonSerializable;
use TypeError;

/**
 * An abstract ArrayObject-based collection with runtime-validated writes.
 *
 * Construction, explicit write methods and unserialization validate item types.
 * Native SPL iterator writes and foreach-by-reference access ArrayObject's
 * inherited storage directly and do not invoke these validators. This native
 * interoperability is intentionally preserved in compatible 1.x versions.
 *
 * See docs/compatibility.md for the exact runtime validation contract.
 *
 * The accepted type is declared in `$expected_type`: one type (`int`, `User::class`), a union (`int|string`,
 * `User|null`) or a nullable (`?int`). See docs/types.md.
 *
 * @template TValue
 * @extends ArrayObject<array-key, TValue>
 */
abstract class TypedArray extends ArrayObject implements JsonSerializable
{
    /** Names that stand for a built-in type, each with the name it is normalized to. */
    private const BUILTIN = [
        'int' => 'integer', 'integer' => 'integer',
        'float' => 'double', 'double' => 'double',
        'string' => 'string',
        'bool' => 'boolean', 'boolean' => 'boolean',
        'array' => 'array',
        'object' => 'object',
        'resource' => 'resource',
        'resource (closed)' => 'resource (closed)',
        'null' => 'NULL',
        'unknown type' => 'unknown type',
        'mixed' => 'mixed',
        'callable' => 'callable',
        'iterable' => 'iterable',
        'false' => 'false',
        'true' => 'true',
    ];

    /** @var array<string, string> The test of each built-in type that one function settles. */
    private const TESTS = [
        'integer' => 'is_int', 'double' => 'is_float', 'string' => 'is_string', 'boolean' => 'is_bool',
        'array' => 'is_array', 'object' => 'is_object', 'NULL' => 'is_null',
    ];

    /** @var array<string, true> Built-in types a value's `gettype()` alone decides. */
    private const KINDS = ['integer' => true, 'double' => true, 'string' => true, 'boolean' => true, 'array' => true, 'object' => true, 'NULL' => true];

    /** @var array<string, string> Every normalized built-in name. */
    private const BUILTIN_NORMAL = [
        'integer' => 'integer', 'double' => 'double', 'string' => 'string', 'boolean' => 'boolean', 'array' => 'array',
        'object' => 'object', 'resource' => 'resource', 'resource (closed)' => 'resource (closed)', 'NULL' => 'NULL',
        'unknown type' => 'unknown type', 'mixed' => 'mixed', 'callable' => 'callable', 'iterable' => 'iterable',
        'false' => 'false', 'true' => 'true',
    ];

    /** @var array<string, list<string>> The alternatives of each declaration, parsed once. */
    private static array $parsed = [];

    /** @var array<string, array{string, mixed}> How each declaration is checked, worked out once. */
    private static array $plans = [];

    /** @var array<class-string, bool> Whether a subclass keeps the library's own `validate()` and `accepts()`. */
    private static array $stock = [];

    /** Rules each item takes, by name, with the arguments they accept. */
    private const ITEM_RULES = [
        'minLength' => 'count', 'maxLength' => 'count', 'pattern' => 'pattern',
        'minimum' => 'number', 'maximum' => 'number', 'exclusiveMinimum' => 'number', 'exclusiveMaximum' => 'number',
        'multipleOf' => 'divisor',
    ];

    /** Rules the whole collection takes, by name, with the arguments they accept. */
    private const ARRAY_RULES = ['minItems' => 'count', 'maxItems' => 'count', 'uniqueItems' => 'flag'];

    /** @var array<class-string, true> Subclasses whose rules have been checked once. */
    private static array $checkedRules = [];

    protected string $expected_type;

    /**
     * Rules every item must satisfy, besides its type: `minLength`, `maxLength`, `pattern`, `minimum`, `maximum`,
     * `exclusiveMinimum`, `exclusiveMaximum` and `multipleOf`. Each applies only to the values it is about (lengths and
     * patterns to strings, the others to numbers), as in JSON Schema. See docs/rules.md.
     *
     * @var array<string, int|float|string>
     */
    protected array $item_rules = [];

    /**
     * Rules the collection as a whole must satisfy: `minItems`, `maxItems` and `uniqueItems`.
     *
     * @var array<string, int|bool>
     */
    protected array $array_rules = [];

    /**
     * Constructor method for the class.
     *
     * @param array<array-key, TValue> $items An optional array of items to initialize and validate.
     * @return void
     */
    public function __construct(array $items = [])
    {
        $this->validateExpectedType();

        $this->checkAll($items);

        parent::__construct($items);
    }

    /**
     * Builds the collection without checking the type or the rules of the items. Only for items that have already been
     * checked, such as those a decoder has just built with their exact type. Later writes (`append()`, `$list[] = ...`,
     * `exchangeArray()`) are checked as usual.
     *
     * The collection is built without running a constructor, so its type must be declared in the class
     * (`protected string $expected_type = User::class;`), as in every subclass of this library but `GenericArray`.
     *
     * @param array<array-key, TValue> $items
     * @return static
     */
    public static function trusted(array $items = []): static
    {
        $collection = (new \ReflectionClass(static::class))->newInstanceWithoutConstructor();
        $collection->storeUnchecked($items);
        return $collection;
    }

    /** @param array<array-key, mixed> $items */
    private function storeUnchecked(array $items): void
    {
        parent::__construct($items);
    }

    /**
     * Checks that the expected type is defined and well formed.
     *
     * @throws TypeError If it is empty or cannot be parsed.
     */
    private function validateExpectedType(): void
    {
        if (empty($this->expected_type)) {
            throw new TypeError('The expected type must be defined in the implementing class.');
        }

        $this->accepted();

        if (!isset(self::$checkedRules[static::class])) {
            self::checkRuleDeclaration($this->item_rules, self::ITEM_RULES, '$item_rules');
            self::checkRuleDeclaration($this->array_rules, self::ARRAY_RULES, '$array_rules');
            self::$checkedRules[static::class] = true;
        }
    }

    /**
     * A misspelt or unsupported rule would otherwise check nothing, silently.
     *
     * @param array<mixed> $rules
     * @param array<string, string> $known
     */
    private static function checkRuleDeclaration(array $rules, array $known, string $property): void
    {
        foreach ($rules as $name => $argument) {
            $kind = \is_string($name) ? ($known[$name] ?? null) : null;
            $valid = match ($kind) {
                'count' => \is_int($argument) && $argument >= 0,
                'number' => \is_int($argument) || \is_float($argument),
                'divisor' => (\is_int($argument) || \is_float($argument)) && $argument > 0,
                'flag' => \is_bool($argument),
                'pattern' => \is_string($argument) && @preg_match(self::regex($argument), '') !== false,
                default => false,
            };
            if (!$valid) {
                throw new \LogicException($kind === null
                    ? sprintf('Unknown rule %s in %s; supported: %s.', var_export($name, true), $property, implode(', ', array_keys($known)))
                    : sprintf('Invalid argument for rule %s in %s.', $name, $property));
            }
        }
    }

    /** A JSON Schema pattern as a PCRE expression: unanchored, Unicode. */
    private static function regex(string $pattern): string
    {
        return '~' . str_replace('~', '\\~', $pattern) . '~u';
    }

    /**
     * Validates the given value against the expected type.
     *
     * @param mixed $value The value to validate.
     * @return void
     * @throws TypeError If the value doesn't match the expected type.
     */
    protected function validate(mixed $value): void
    {
        if ($this->accepts($value)) {
            return;
        }
        $type = \gettype($value);
        $this->throwTypeError($type === 'object' && !\in_array('object', $this->accepted(), true) ? \get_debug_type($value) : $type);
    }

    /** Whether a value would be accepted. Never throws. */
    public function accepts(mixed $value): bool
    {
        [$mode, $data] = self::$plans[$this->expected_type] ?? $this->plan();
        switch ($mode) {
            case 'test':
                return $data($value);
            case 'class':
                return $value instanceof $data;
            case 'kinds':
                return isset($data[\gettype($value)]);
            case 'any':
                return true;
        }
        foreach ($data as $type) {
            if (self::matches($type, $value)) {
                return true;
            }
        }
        return false;
    }

    /**
     * How a declaration is checked, decided once: a single `is_*` test, a single class, a set of `gettype()` names, or
     * the alternatives one by one.
     *
     * @return array{string, mixed}
     */
    private function plan(): array
    {
        $types = $this->accepted();
        $type = $types[0];
        $plan = match (true) {
            \count($types) === 1 && $type === 'mixed' => ['any', null],
            \count($types) === 1 && isset(self::TESTS[$type]) => ['test', self::TESTS[$type]],
            \count($types) === 1 && !isset(self::BUILTIN_NORMAL[$type]) => ['class', $type],
            ($kinds = self::kinds($types)) !== null => ['kinds', $kinds],
            default => ['loop', $types],
        };
        return self::$plans[$this->expected_type] = $plan;
    }

    /**
     * Checks a whole list. A class that keeps the library's own checks gets one tight loop for the common declarations;
     * one that overrides `validate()` or `accepts()` is asked about each item, as ever. Either way the first bad item
     * is reported by `validate()`, so the message is the same.
     *
     * @param array<array-key, mixed> $items
     */
    private function checkAll(array $items): void
    {
        $this->checkTypes($items);
        if ($this->item_rules !== []) {
            foreach ($items as $item) {
                $this->checkItemRules($item);
            }
        }
        if ($this->array_rules !== []) {
            $this->checkArrayRules($items);
        }
    }

    /** @param array<array-key, mixed> $items */
    private function checkTypes(array $items): void
    {
        $types = $this->accepted();
        if (!(self::$stock[static::class] ??= $this->keepsStockChecks())) {
            foreach ($items as $item) {
                $this->validate($item);
            }
            return;
        }
        $type = $types[0];
        $count = \count($types);
        $bad = null;
        if ($count === 1 && $type === 'mixed') {
            return;
        }
        if ($count === 1 && $type === 'integer') {
            foreach ($items as $item) {
                if (!\is_int($item)) {
                    $bad = [$item];
                    break;
                }
            }
        } elseif ($count === 1 && $type === 'string') {
            foreach ($items as $item) {
                if (!\is_string($item)) {
                    $bad = [$item];
                    break;
                }
            }
        } elseif ($count === 1 && ($function = self::TESTS[$type] ?? null) !== null) {
            foreach ($items as $item) {
                if (!$function($item)) {
                    $bad = [$item];
                    break;
                }
            }
        } elseif ($count === 1 && !isset(self::BUILTIN_NORMAL[$type])) {
            foreach ($items as $item) {
                if (!$item instanceof $type) {
                    $bad = [$item];
                    break;
                }
            }
        } elseif (($kinds = self::kinds($types)) !== null) {
            foreach ($items as $item) {
                if (!isset($kinds[\gettype($item)])) {
                    $bad = [$item];
                    break;
                }
            }
        } else {
            foreach ($items as $item) {
                if (!$this->accepts($item)) {
                    $bad = [$item];
                    break;
                }
            }
        }
        if ($bad !== null) {
            $this->validate($bad[0]);
        }
    }

    /**
     * Checks one item against `$item_rules`. A rule about strings ignores other values, and a rule about numbers
     * ignores non-numbers, as in JSON Schema; so `int|string` items can carry both kinds of rule.
     *
     * @throws RuleViolation
     */
    private function checkItemRules(mixed $item): void
    {
        foreach ($this->item_rules as $rule => $limit) {
            if (\is_string($item)) {
                if ($rule === 'pattern') {
                    if (preg_match(self::regex((string) $limit), $item) !== 1) {
                        $this->violation('item', $rule, $limit, var_export($item, true));
                    }
                    continue;
                }
                if ($rule !== 'minLength' && $rule !== 'maxLength') {
                    continue;
                }
                // Lengths count Unicode code points, not bytes, without needing mbstring.
                $length = preg_match_all('/./us', $item);
                if ($length === false) {
                    $this->violation('item', $rule, $limit, 'a string that is not valid UTF-8');
                }
                if ($rule === 'minLength' ? $length < $limit : $length > $limit) {
                    $this->violation('item', $rule, $limit, "a string of $length characters");
                }
                continue;
            }
            if ((!\is_int($item) && !\is_float($item)) || $rule === 'pattern' || $rule === 'minLength' || $rule === 'maxLength') {
                continue;
            }
            $valid = match ($rule) {
                'minimum' => $item >= $limit,
                'maximum' => $item <= $limit,
                'exclusiveMinimum' => $item > $limit,
                'exclusiveMaximum' => $item < $limit,
                default => \is_string($limit) || self::isMultipleOf($item, $limit),
            };
            if (!$valid) {
                $this->violation('item', $rule, $limit, var_export($item, true));
            }
        }
    }

    /**
     * Whether a number is a multiple of another. The quotient of two floats is only as exact as the floats
     * (392.4 / 0.00001 is not exactly 39240000), so it is compared with the rounding error a double can carry.
     */
    private static function isMultipleOf(int|float $value, int|float $divisor): bool
    {
        if (\is_int($value) && \is_int($divisor)) {
            return $value % $divisor === 0;
        }
        $quotient = $value / $divisor;
        return is_finite($quotient) && abs($quotient - round($quotient)) <= max(1.0E-9, abs($quotient) * 8 * PHP_FLOAT_EPSILON);
    }

    /**
     * Checks a whole list against `$array_rules`.
     *
     * @param array<array-key, mixed> $items
     * @throws RuleViolation
     */
    private function checkArrayRules(array $items): void
    {
        $count = \count($items);
        foreach ($this->array_rules as $rule => $limit) {
            if ($rule === 'minItems' && $count < $limit || $rule === 'maxItems' && $count > $limit) {
                $this->violation('array', $rule, $limit, "$count items");
            }
            if ($rule === 'uniqueItems' && $limit === true && ($repeated = self::firstRepeated($items)) !== null) {
                $this->violation('array', $rule, $limit, 'the repeated item ' . $repeated);
            }
        }
    }

    /**
     * The first item that equals an earlier one, described; null when all differ. Numbers compare by value (1 and 1.0
     * are equal), arrays and objects by their contents, and everything else strictly, as JSON Schema's uniqueItems.
     *
     * @param array<array-key, mixed> $items
     */
    private static function firstRepeated(array $items): ?string
    {
        $seen = [];
        foreach ($items as $item) {
            $key = match (true) {
                \is_int($item), \is_float($item) => 'n:' . ((float) $item == (int) $item && abs((float) $item) < 1e15 ? (string) (int) $item : var_export((float) $item, true)),
                \is_string($item) => 's:' . $item,
                \is_bool($item) => 'b:' . (int) $item,
                $item === null => 'null',
                \is_array($item), \is_object($item) => 'v:' . self::contents($item),
                default => null,
            };
            if ($key === null) {
                continue;
            }
            if (isset($seen[$key])) {
                return \is_scalar($item) || $item === null ? var_export($item, true) : \get_debug_type($item);
            }
            $seen[$key] = true;
        }
        return null;
    }

    /**
     * What an array or object holds, for comparing two of them. An object that cannot be serialized (a closure)
     * equals only itself.
     *
     * @param array<mixed>|object $value
     */
    private static function contents(array|object $value): string
    {
        try {
            return serialize($value);
        } catch (\Throwable) {
            return \is_object($value) ? '#' . spl_object_id($value) : '#array';
        }
    }

    /** @throws RuleViolation */
    private function violation(string $what, string $rule, mixed $limit, string $given): void
    {
        throw new RuleViolation(sprintf(
            '%s %s %s: %s given.',
            $what === 'item' ? 'Incorrect array item. Must satisfy' : 'Incorrect array. Must satisfy',
            $rule,
            var_export($limit, true),
            $given
        ));
    }

    /**
     * The `gettype()` names a declaration accepts, when the type of a value alone decides it (no class, `callable`,
     * `iterable`, `false` or `true` among the alternatives); null otherwise.
     *
     * @param list<string> $types
     * @return array<string, true>|null
     */
    private static function kinds(array $types): ?array
    {
        $kinds = [];
        foreach ($types as $type) {
            if (!isset(self::KINDS[$type])) {
                return null;
            }
            $kinds[$type === 'integer' ? 'integer' : $type] = true;
        }
        return $kinds;
    }

    private function keepsStockChecks(): bool
    {
        return (new \ReflectionMethod($this, 'validate'))->getDeclaringClass()->getName() === self::class
            && (new \ReflectionMethod($this, 'accepts'))->getDeclaringClass()->getName() === self::class;
    }

    /** The type declaration as written in the subclass. */
    public function getExpectedType(): string
    {
        return $this->expected_type;
    }

    /** Whether the collection holds no items. */
    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }

    /**
     * The first item, or null when empty.
     *
     * @return TValue|null
     */
    public function first(): mixed
    {
        foreach ($this as $item) {
            return $item;
        }
        return null;
    }

    /**
     * The last item, or null when empty.
     *
     * @return TValue|null
     */
    public function last(): mixed
    {
        $items = $this->getArrayCopy();
        return $items === [] ? null : $items[array_key_last($items)];
    }

    /**
     * The items the callback keeps (those that are truthy when there is none), in a collection of the same class and
     * type. Keys are preserved.
     *
     * @param (callable(TValue): bool)|null $keep
     * @return static
     */
    public function filter(?callable $keep = null): static
    {
        $items = $this->getArrayCopy();
        $copy = clone $this;
        $copy->exchangeArray($keep === null ? array_filter($items) : array_filter($items, $keep));
        return $copy;
    }

    /**
     * The result of the callback for each item, as a plain array (the results need not be of the declared type). Keys
     * are preserved.
     *
     * @template TResult
     * @param callable(TValue): TResult $transform
     * @return array<array-key, TResult>
     */
    public function map(callable $transform): array
    {
        $results = [];
        foreach ($this->getArrayCopy() as $key => $item) {
            $results[$key] = $transform($item);
        }
        return $results;
    }

    /**
     * A typed array of any declared type, without writing a subclass. Given a class name, static analysis knows the
     * type of its items (`TypedArray::of(User::class)` is a `GenericArray<User>`); any other type is `mixed` to it.
     *
     * @template TClass of object
     * @param class-string<TClass>|string $type
     * @param array<array-key, mixed> $items
     * @return ($type is class-string<TClass> ? GenericArray<TClass> : GenericArray<mixed>)
     */
    public static function of(string $type, array $items = []): GenericArray
    {
        return new GenericArray($type, $items);
    }

    /**
     * The items as a plain array, for the functions that only accept one.
     *
     * @return array<array-key, TValue>
     */
    public function toArray(): array
    {
        return $this->getArrayCopy();
    }

    /**
     * The declaration split into alternatives, each a normalized built-in name or a class or interface name.
     *
     * @return list<string>
     */
    private function accepted(): array
    {
        return self::$parsed[$this->expected_type] ??= self::parse($this->expected_type);
    }

    /** @return list<string> */
    private static function parse(string $declaration): array
    {
        $names = explode('|', str_starts_with($declaration, '?') ? substr($declaration, 1) . '|null' : $declaration);
        $types = [];
        foreach ($names as $name) {
            $name = trim($name);
            $builtin = self::BUILTIN[strtolower($name)] ?? null;
            if ($builtin === null) {
                $name = ltrim($name, '\\');
                if ($name === '' || !(class_exists($name) || interface_exists($name))) {
                    throw new TypeError('The expected type must be a valid primitive type, class name, or interface name.');
                }
            }
            $types[] = $builtin ?? $name;
        }
        return array_values(array_unique($types));
    }

    private static function matches(string $type, mixed $value): bool
    {
        return match ($type) {
            'integer' => \is_int($value),
            'double' => \is_float($value),
            'string' => \is_string($value),
            'boolean' => \is_bool($value),
            'array' => \is_array($value),
            'object' => \is_object($value),
            'resource' => \is_resource($value),
            'resource (closed)' => \gettype($value) === 'resource (closed)',
            'NULL' => $value === null,
            'unknown type' => \gettype($value) === 'unknown type',
            'mixed' => true,
            'callable' => \is_callable($value),
            'iterable' => \is_iterable($value),
            'false' => $value === false,
            'true' => $value === true,
            default => $value instanceof $type,
        };
    }

    /**
     * Throws a TypeError indicating that an array item doesn't match the expected type.
     *
     * Constructs an error message using the expected type and the actual type provided,
     * then throws a TypeError with the formatted message.
     *
     * @param string $actual_type The type of the item if caused the error.
     *
     * @return void
     * @throws TypeError
     */
    private function throwTypeError(string $actual_type): void
    {
        throw new TypeError(sprintf(
            'Incorrect array item. Must be of type %s, %s given.',
            $this->expected_type,
            $actual_type
        ));
    }

    /**
     * Append a value to the array.
     *
     * @param TValue $value The value to be validated and appended to the array.
     * @return void
     */
    public function append(mixed $value): void
    {
        // offsetSet() validates, and is what ArrayObject::append() calls: validating here too would check every value twice.
        $this->offsetSet(null, $value);
    }

    /**
     * Sets the value at the specified offset in the array.
     *
     * @param mixed $key The key at which to set the value.
     * @param TValue $value The value to set in the array, which will be validated.
     * @return void
     * @throws TypeError If the value does not have the expected type.
     */
    public function offsetSet(mixed $key, mixed $value): void
    {
        $this->validate($value);
        if ($this->item_rules !== []) {
            $this->checkItemRules($value);
        }
        if ($this->array_rules !== []) {
            // The list as it would be, so that maxItems and uniqueItems see the new item in place.
            $items = $this->getArrayCopy();
            if ($key === null) {
                $items[] = $value;
            } else {
                $items[$key] = $value;
            }
            $this->checkArrayRules($items);
        }
        parent::offsetSet($key, $value);
    }

    /**
     * Removes an item, unless the collection would then have fewer than `minItems`.
     *
     * @param mixed $key
     * @throws RuleViolation
     */
    public function offsetUnset(mixed $key): void
    {
        if (isset($this->array_rules['minItems']) && $this->offsetExists($key)) {
            $this->checkArrayRules(array_slice($this->getArrayCopy(), 1));
        }
        parent::offsetUnset($key);
    }


    /**
     * Validates every value before replacing the backing array.
     *
     * @param array<array-key, TValue>|object $array
     * @return array<array-key, TValue> The previous contents.
     */
    public function exchangeArray(array|object $array): array
    {
        $items = is_array($array)
            ? $array
            : ($array instanceof \Traversable ? iterator_to_array($array) : (array) $array);

        $this->checkAll($items);

        return parent::exchangeArray($items);
    }

    /**
     * Validates the native ArrayObject serialization format on restoration.
     *
     * @param array<mixed> $data
     */
    public function __unserialize(array $data): void
    {
        // Restore into an isolated instance so a failed validation cannot alter this object's
        // storage, properties, flags or iterator class, and without running a subclass
        // constructor. A type defined in the constructor is uninitialized here: it must come
        // from the payload, and be valid.
        $restored = (new \ReflectionClass($this))->newInstanceWithoutConstructor();
        $restored->validateSerializedData($data, $this->expected_type ?? null);
        parent::__unserialize($data);
    }

    /** @param array<mixed> $data */
    private function validateSerializedData(array $data, ?string $declaredType): void
    {
        parent::__unserialize($data);
        $this->validateExpectedType();

        // A subclass that declares its type must keep it, even if the payload was tampered with.
        if ($declaredType !== null && $this->expected_type !== $declaredType) {
            throw new TypeError('Cannot change the expected array type during unserialization.');
        }

        $this->checkAll($this->getArrayCopy());
    }

    /**
     * Prepares data for JSON serialization.
     *
     * Converts the current object into an array structure suitable for JSON encoding.
     *
     * @return array<array-key, TValue> Returns the array contents.
     */
    public function jsonSerialize(): array
    {
        return (array)$this;
    }

    /**
     * Converts the current object to its string representation.
     *
     * Returns the class name; triggering E_NOTICE via trigger_error() is
     * unsupported and raises ValueError on modern PHP versions.
     *
     * @return string Returns the class name of the current object.
     */
    public function __toString(): string
    {
        return get_class($this);
    }
}