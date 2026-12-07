<?php

declare(strict_types=1);

namespace TypedArray\StaticAnalysis;

use TypedArray\IntegerArray;
use TypedArray\StringArray;
use TypedArray\TypedArray;
use function PHPStan\Testing\assertType;

class Customer {}
class VipCustomer extends Customer {}

/** @extends TypedArray<Customer> */
final class CustomerArray extends TypedArray
{
    protected string $expected_type = Customer::class;
}

$integers = new IntegerArray([1, 2, 3]);
assertType('int|null', $integers[0]);

$strings = new StringArray(['a', 'b']);
assertType('string|null', $strings[0]);

$customers = new CustomerArray([new Customer(), new VipCustomer()]);
assertType(Customer::class . '|null', $customers[0]);

assertType('int|null', $integers->first());
assertType('int|null', $integers->last());
assertType(IntegerArray::class, $integers->filter(static fn (int $item): bool => $item > 1));
assertType('array<int>', $integers->toArray());
foreach ($integers as $item) {
    assertType('int', $item);
}

assertType('TypedArray\\GenericArray<' . Customer::class . '>', TypedArray::of(Customer::class, [new Customer()]));
assertType(Customer::class . '|null', TypedArray::of(Customer::class)->first());
assertType('TypedArray\\GenericArray<mixed>', TypedArray::of('int|string', [1, 'a']));
