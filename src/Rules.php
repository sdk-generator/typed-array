<?php

namespace TypedArray;

/** @internal Rule evaluation, loaded only by collections that declare rules. */
final class Rules
{
    /** Rules each item takes, by name, with the arguments they accept. */
    private const ITEM_RULES = [
        'minLength' => 'count', 'maxLength' => 'count', 'pattern' => 'pattern',
        'minimum' => 'number', 'maximum' => 'number', 'exclusiveMinimum' => 'number', 'exclusiveMaximum' => 'number',
        'multipleOf' => 'divisor',
    ];

    /** Rules the whole collection takes, by name, with the arguments they accept. */
    private const ARRAY_RULES = ['minItems' => 'count', 'maxItems' => 'count', 'uniqueItems' => 'flag'];

    /** @param array<mixed> $itemRules
     * @param array<mixed> $arrayRules
     */
    public static function checkDeclarations(array $itemRules, array $arrayRules): void
    {
        self::checkRuleDeclaration($itemRules, self::ITEM_RULES, '$item_rules');
        self::checkRuleDeclaration($arrayRules, self::ARRAY_RULES, '$array_rules');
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
                'number' => \is_int($argument) || (\is_float($argument) && is_finite($argument)),
                'divisor' => (\is_int($argument) || \is_float($argument)) && $argument > 0 && is_finite((float) $argument),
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
     * Checks one item against `$item_rules`. A rule about strings ignores other values, and a rule about numbers
     * ignores non-numbers, as in JSON Schema; so `int|string` items can carry both kinds of rule.
     *
     * @param array<string, int|float|string> $rules
     * @throws RuleViolation
     */
    public static function checkItemRules(array $rules, mixed $item): void
    {
        foreach ($rules as $rule => $limit) {
            if (\is_string($item)) {
                if ($rule === 'pattern') {
                    if (preg_match(self::regex((string) $limit), $item) !== 1) {
                        self::violation('item', $rule, $limit, var_export($item, true));
                    }
                    continue;
                }
                if ($rule !== 'minLength' && $rule !== 'maxLength') {
                    continue;
                }
                // Lengths count Unicode code points, not bytes, without needing mbstring.
                $length = preg_match_all('/./us', $item);
                if ($length === false) {
                    self::violation('item', $rule, $limit, 'a string that is not valid UTF-8');
                }
                if ($rule === 'minLength' ? $length < $limit : $length > $limit) {
                    self::violation('item', $rule, $limit, "a string of $length characters");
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
                self::violation('item', $rule, $limit, var_export($item, true));
            }
        }
    }

    private static function isMultipleOf(int|float $value, int|float $divisor): bool
    {
        if (\is_int($value) && \is_int($divisor)) {
            return $value % $divisor === 0;
        }
        if (!is_finite((float) $value)) {
            return false;
        }

        [$valueDigits, $valuePower] = self::decimalParts($value);
        [$divisorDigits, $divisorPower] = self::decimalParts($divisor);
        $places = $valuePower - $divisorPower;
        if ($valueDigits === 0) {
            return true;
        }
        if ($places < 0) {
            // The value's significand has no trailing zero that could cancel the larger divisor scale.
            return false;
        }

        // Cancel the powers of ten against the divisor without building an integer that could overflow.
        for ($twos = $places; $twos > 0 && $divisorDigits % 2 === 0; --$twos) {
            $divisorDigits = intdiv($divisorDigits, 2);
        }
        for ($fives = $places; $fives > 0 && $divisorDigits % 5 === 0; --$fives) {
            $divisorDigits = intdiv($divisorDigits, 5);
        }
        return $valueDigits % $divisorDigits === 0;
    }

    /**
     * The signed significand and power of ten of the shortest round-trip decimal.
     *
     * @return array{int, int}
     */
    private static function decimalParts(int|float $value): array
    {
        if (\is_int($value)) {
            $encoded = (string) $value;
        } else {
            // The shortest representation keeps every significant digit, independently of the caller's JSON settings.
            $precision = ini_get('serialize_precision');
            $changed = $precision !== false && $precision !== '-1' && ini_set('serialize_precision', '-1') !== false;
            try {
                $encoded = json_encode($value, JSON_THROW_ON_ERROR);
            } finally {
                if ($changed) {
                    ini_set('serialize_precision', $precision);
                }
            }
        }

        $parts = explode('e', $encoded, 2);
        $decimal = $parts[0];
        $point = strpos($decimal, '.');
        $fraction = $point === false ? 0 : strlen($decimal) - $point - 1;
        $digits = str_replace('.', '', $decimal);
        $significand = rtrim($digits, '0');

        return [(int) $significand, (int) ($parts[1] ?? 0) - $fraction + strlen($digits) - strlen($significand)];
    }

    /**
     * Checks collection rules against the items, or against their count when no uniqueness rule applies.
     *
     * @param array<string, int|bool> $rules
     * @param array<array-key, mixed>|int $items
     * @throws RuleViolation
     */
    public static function checkArrayRules(array $rules, array|int $items): void
    {
        $count = \is_int($items) ? $items : \count($items);
        foreach ($rules as $rule => $limit) {
            if ($rule === 'minItems' && $count < $limit || $rule === 'maxItems' && $count > $limit) {
                self::violation('array', $rule, $limit, "$count items");
            }
            if ($rule === 'uniqueItems' && $limit === true && \is_array($items) && ($repeated = self::firstRepeated($items)) !== null) {
                self::violation('array', $rule, $limit, 'the repeated item ' . $repeated);
            }
        }
    }

    /** @param array<array-key, mixed> $items */
    private static function firstRepeated(array $items): ?string
    {
        $seen = [];
        foreach ($items as $item) {
            if (\is_resource($item) || \gettype($item) === 'resource (closed)') {
                continue;
            }
            try {
                $key = serialize(self::jsonContents($item));
            } catch (\Throwable) {
                // A custom object that cannot supply a JSON value still compares by identity.
                $key = \is_object($item) ? '#' . spl_object_id($item) : '#array';
            }
            if (isset($seen[$key])) {
                return \is_scalar($item) || $item === null ? var_export($item, true) : \get_debug_type($item);
            }
            $seen[$key] = true;
        }
        return null;
    }

    /** Canonical JSON values keep list order, sort object members and compare numbers by value. */
    private static function jsonContents(mixed $value, int $depth = 0): mixed
    {
        if ($depth === 512) {
            return ['native', serialize($value)];
        }
        if (\is_float($value)) {
            // Use the first value above the integer range as the exclusive upper bound.
            if ($value >= PHP_INT_MIN && $value < -(float) PHP_INT_MIN && floor($value) === $value) {
                return (int) $value;
            }
            return ['float', pack('E', $value)];
        }
        if ($value instanceof \Closure || $value instanceof \UnitEnum && !$value instanceof \BackedEnum) {
            return ['identity', spl_object_id($value)];
        }
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if ($value instanceof \JsonSerializable) {
            $json = $value->jsonSerialize();
            if ($json !== $value) {
                return self::jsonContents($json, $depth + 1);
            }
        }
        if (\is_object($value)) {
            $members = get_object_vars($value);
            $kind = 'object';
        } elseif (\is_array($value)) {
            $members = $value;
            // Keep the PHP 8.0 minimum, where array_is_list() is not available.
            $kind = $members === [] || array_keys($members) === range(0, \count($members) - 1) ? 'list' : 'object';
        } else {
            return $value;
        }
        if ($kind === 'object') {
            ksort($members, SORT_STRING);
        }
        foreach ($members as $key => $member) {
            // The input can contain references. A newly built array keeps normalization from writing through them.
            $normalized[$key] = self::jsonContents($member, $depth + 1);
        }
        return [$kind, $normalized ?? []];
    }

    /** @throws RuleViolation */
    private static function violation(string $what, string $rule, mixed $limit, string $given): void
    {
        throw new RuleViolation(sprintf(
            '%s %s %s: %s given.',
            $what === 'item' ? 'Incorrect array item. Must satisfy' : 'Incorrect array. Must satisfy',
            $rule,
            var_export($limit, true),
            $given
        ));
    }
}
