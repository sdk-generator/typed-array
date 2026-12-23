# Collections of objects

A class name restricts the collection to instances of that class and its subclasses. Use an interface when unrelated classes should share a collection.

```php
use TypedArray\TypedArray;

interface Recipient
{
    public function address(): string;
}

final class Subscriber implements Recipient
{
    public function __construct(private string $email) {}

    public function address(): string
    {
        return $this->email;
    }
}

final class Recipients extends TypedArray
{
    protected Recipient $type;
}

$alice = new Subscriber('alice@example.test');
$recipients = new Recipients(['primary' => $alice]);
$recipients->append(new Subscriber('bob@example.test'));

foreach ($recipients as $recipient) {
    echo $recipient->address(), PHP_EOL;
}
```

The collection keeps the original objects. Changing an object's state is visible through every reference to it. An array containing an `email` field cannot be inserted as a `Recipient`. Construct the object first.

## Validate values where you create them

A collection knows whether a value is a `Recipient`. The code that creates a subscriber is responsible for deciding whether the address is usable. Keep business rules in that code so they also apply when a subscriber is used outside a collection.

For a concrete class and a subclass, see `examples/class.php` in the source checkout. See also [object identity and storage](compatibility.md).
