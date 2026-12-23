<?php

declare(strict_types=1);

namespace TypedArray\StaticAnalysis;

use TypedArray\TypedArray;
use function PHPStan\Testing\assertType;

class Customer {}
class VipCustomer extends Customer {}

final class CustomerArray extends TypedArray
{
    protected Customer|int $type;
}

$customers = new CustomerArray([new Customer(), new VipCustomer(), 42]);
$customers[] = new Customer();
$customers->append(7);
assertType(CustomerArray::class, clone $customers);
