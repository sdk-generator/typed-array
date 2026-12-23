# Migrating 1.x collection rules

The 1.5 API supported rules such as `minLength` and `uniqueItems`. In 2.0, TypedArray checks the declared PHP type. Additional constraints belong to the application that requires them.

For example, an order can require at least one product code even though an empty collection of strings is valid elsewhere.

```php
use TypedArray\StringArray;

final class Order
{
    private StringArray $codes;

    public function __construct(StringArray $codes)
    {
        if (count($codes) === 0) {
            throw new InvalidArgumentException('An order needs a product code.');
        }

        $this->codes = clone $codes;
    }
}

$codes = new StringArray(['SKU-123']);
$order = new Order($codes);
```

The constructor enforces the order's minimum size. Cloning the collection keeps later additions and removals by the caller separate from the order. The clone is shallow.

[Migration checklist](migration.md) · [Original 1.5.0 rules and trusted builds](https://github.com/sdk-generator/typed-array/blob/1.5.0/docs/rules.md)
