<?php

namespace TypedArray;

use ValueError;

/**
 * A value of the right type that breaks one of the collection's rules (`$item_rules` or `$array_rules`).
 *
 * A wrong type is still a `TypeError`; a rule is about the value, so it is a `ValueError`.
 */
final class RuleViolation extends ValueError
{
}
