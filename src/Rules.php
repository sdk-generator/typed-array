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
     * @param array<string, int|bool> $rules
     * @param array<array-key, mixed> $items
     * @throws RuleViolation
     */
    public static function checkArrayRules(array $rules, array $items): void
    {
        $count = \count($items);
        foreach ($rules as $rule => $limit) {
            if ($rule === 'minItems' && $count < $limit || $rule === 'maxItems' && $count > $limit) {
                self::violation('array', $rule, $limit, "$count items");
            }
            if ($rule === 'uniqueItems' && $limit === true && ($repeated = self::firstRepeated($items)) !== null) {
                self::violation('array', $rule, $limit, 'the repeated item ' . $repeated);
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
