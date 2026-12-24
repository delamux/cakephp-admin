# Classes and Modules Standards

## Rules

1. **Minimum scope for maximum cohesion**. If a method only uses a constant and nobody else does, put it inside the method

2. **Simple constructors**. If creation needs validation, add a named constructor (`fromString()`, `create()`) and make `__construct` private. If there is no real validation, do not add factory methods

3. **Class organization**: constants, public constructor(s) if any, private constructor, public API, then private methods. Use constructor property promotion

4. **Encapsulation by default**. `private` for methods and properties, `final` for classes not designed for extension. Limit accessibility

5. **Apply Law of Demeter and Tell, Don't Ask**

6. **Avoid anemic models**. Classes encapsulate behavior, except at application boundaries where plain data carriers are used. Cake Entities hold one record's state and behavior; rules spanning records live in the Table or `src/Domain` (see `.claude/skills/guidelines/cakephp-mvc/SKILL.md`)

7. **Complete objects at construction**. Fully initialized when created

8. **No magic getters/setters**. Use explicit methods (`calculateTotal()`, `uptime()`) or `public readonly` promoted properties. (Cake Entity accessors `_getFullName()` are the framework's mechanism, used for virtual fields only)

9. **No underscore prefix for your own private members**. Use `private`, not `$_role`

10. **No singletons**. Shared instances are registered in `Application::services()` and injected

11. **Composition over inheritance**. Avoid inheritance beyond what Cake requires (Table, Entity, Controller, Command)

12. **Domain-specific types**. Build value objects and enums with behavior, especially in the application domain

## Examples

```php
<?php
declare(strict_types=1);

// Tell, Don't Ask and Law of Demeter:
// WORSE - ask, then decide outside
if ($order->customer->address->city === 'Madrid') {
    $order->applyDiscount(10);
}

// BETTER - tell
$order->applyDiscountForCity('Madrid', 10);

// WORSE - long chain
$city = $user->account->settings->location->city;

// BETTER - single dot
$city = $user->city();

// Anemic vs rich model:
// WORSE - logic outside the object
$total = array_sum(array_map(fn($item) => $item->price, $order->items));

// BETTER
final class Basket
{
    /** @param list<BasketItem> $items */
    public function __construct(private array $items)
    {
    }

    public function calculateTotal(): int
    {
        return array_sum(array_map(fn(BasketItem $item) => $item->price, $this->items));
    }
}

// Underscore prefix and magic accessors:
// WORSE
class Member
{
    private Role $_role;

    public function __get(string $name): mixed
    {
        return $this->{'_' . $name};
    }
}

// BETTER - promoted property and explicit method
final class Member
{
    public function __construct(private Role $role)
    {
    }

    public function role(): Role
    {
        return $this->role;
    }
}

// Named constructor holds the validation
// (InvalidQuantityException is declared in error-handling.md):
final class PositiveQuantity
{
    private function __construct(public readonly int $value)
    {
    }

    public static function of(int $value): self
    {
        if ($value <= 0) {
            throw new InvalidQuantityException('Quantity must be positive');
        }

        return new self($value);
    }
}
```
