# Error Handling

## Framework exceptions first

CakePHP already maps exceptions to HTTP statuses in its error handler. Throw those instead of inventing error codes or returning `false`.

| Situation | Throw | HTTP |
|-----------|-------|------|
| A record required by the operation is missing | `Cake\Datasource\Exception\RecordNotFoundException` | 404 |
| The route or resource does not exist | `Cake\Http\Exception\NotFoundException` | 404 |
| Malformed or invalid request data | `Cake\Http\Exception\BadRequestException` | 400 |
| Authenticated but not allowed | `Cake\Http\Exception\ForbiddenException` | 403 |
| A business invariant is broken | Domain exception (below) | decided by the entry point |

`RecordNotFoundException` comes for free from `$table->get($id)` and `->firstOrFail()`; do not re-implement the check.

## Domain exceptions

Rules that live in `src/Domain/<Area>/` signal violations with a small exception class next to the rule, named by what went wrong. `src/Domain` stays free of `Cake\Http` and `Cake\ORM` (see `.claude/skills/guidelines/cakephp-mvc/references/domain.md`), so a domain exception is a plain `\RuntimeException` subclass named `<Condition>Exception`, like the `OutOfStockException` example in `.claude/skills/guidelines/cakephp-mvc/references/domain.md`.

```php
<?php
declare(strict_types=1);

namespace App\Domain\Orders;

use RuntimeException;

final class OrderAlreadyConfirmedException extends RuntimeException
{
    public static function withId(int $orderId): self
    {
        return new self(sprintf('Order %d is already confirmed', $orderId));
    }
}
```

A second one, thrown by the `PositiveQuantity` example below, lives in `src/Domain/Orders/InvalidQuantityException.php`:

```php
<?php
declare(strict_types=1);

namespace App\Domain\Orders;

use RuntimeException;

final class InvalidQuantityException extends RuntimeException
{
}
```

The entry point (controller or command) decides how to present it, for example turning it into a Flash message or a `BadRequestException`. Do not make the domain know about HTTP.

## Usage Examples

### In value objects (invariants in a named constructor)

```php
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

### In entities and domain rules (invalid state transitions)

```php
public function confirm(Order $order): void
{
    if ($order->status === OrderStatus::Confirmed) {
        throw OrderAlreadyConfirmedException::withId($order->id);
    }
    // ... confirm
}
```

### In a controller (required record)

```php
// The record must exist: RecordNotFoundException becomes a 404
$order = $this->Orders->get($id);

// Authorization failure
if ($order->customer_id !== $this->currentCustomerId()) {
    throw new ForbiddenException('You cannot view this order');
}

// Bad input
if ($quantity < 1) {
    throw new BadRequestException('Quantity must be at least 1');
}
```

## Absence is not an error

Querying for something that may not exist is normal. Express it in the type; PHPStan level 8 then forces the caller to handle it (`.claude/skills/guidelines/cakephp-conventions/references/phpstan.md`).

```php
// Throw - the operation cannot continue without the order
$order = $this->Orders->find('byReference', reference: $reference)->firstOrFail();

// Return null - looking is not an error; the caller must check.
// Not named find*: that prefix is reserved for finders returning a query.
// first() is typed EntityInterface|array|null, so narrow it for PHPStan level 8.
public function orderByReference(string $reference): ?Order
{
    $order = $this->find('byReference', reference: $reference)->first();

    return $order instanceof Order ? $order : null;
}

$order = $this->Orders->orderByReference($reference);
if ($order === null) {
    return $this->redirect(['action' => 'index']);
}

// Return an empty array - no results is valid
/** @return list<Order> */
public function listOpenFor(int $customerId): array
{
    return array_values($this->find('open', customerId: $customerId)->all()->toList());
}
```

Never return `false`, `-1` or an error code to say "not found" or "failed".

## Domain exceptions vs technical exceptions

| Type | Examples | Handling |
|------|----------|----------|
| Domain / request | missing record, invariant broken, forbidden, bad input | Throw the framework or domain exception; the entry point presents it |
| Technical | database connection lost, timeout, filesystem failure | Do not catch it; let it bubble to Cake's error handler, which logs it and returns 500 |

Catch only when you can add value: translate to a domain exception, roll back, or recover. Never write an empty `catch` or `catch (Throwable)` that hides the failure.

## Error messages

### Include
- Human-readable description
- Relevant context (IDs, values)

### Never include
- Stack traces
- Internal implementation details
- Database table names
- File paths

```php
// GOOD
throw new NotFoundException(sprintf('Product %d not found', $productId));

// BAD - exposes internals
throw new NotFoundException("Row missing in 'products' (OrdersTable::findById, src/Model/Table/OrdersTable.php)");
```

## When to throw

### Throw for
- Invariant violations (business rules broken)
- A required record that is missing
- Invalid state transitions
- Forbidden or malformed requests

### Do not throw for
- Optional values (return `?T`)
- Expected empty results (return an empty array)
