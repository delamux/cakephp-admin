# Domain

`src/Domain/<Area>/` holds pure rules, value objects and calculators: code that decides something without touching the ORM or HTTP. It is tested without a database, and Tables, UseCases and controllers call it.

It may receive the application's entities (`App\Model\Entity\*`) as input data and read their fields. New code prefers primitives or value objects.

## Correct: a pure calculator

```php
<?php
declare(strict_types=1);

namespace App\Domain\Orders;

use App\Model\Entity\Order;

final class ShippingCost
{
    public function __construct(
        private int $flatRateCents,
        private int $freeFromCents,
    ) {
    }

    public function for(int $subtotalCents): int
    {
        return $subtotalCents >= $this->freeFromCents ? 0 : $this->flatRateCents;
    }

    /**
     * Allowed: an entity as input data. Read its fields; never load or save it.
     */
    public function forOrder(Order $order): int
    {
        return $this->for($order->total);
    }
}
```

Its test needs no fixtures and no database:

```php
<?php
declare(strict_types=1);

namespace App\Test\TestCase\Domain\Orders;

use App\Domain\Orders\ShippingCost;
use PHPUnit\Framework\TestCase;

final class ShippingCostTest extends TestCase
{
    public function testChargesFlatRateWhenSubtotalIsBelowThreshold(): void
    {
        $shipping = new ShippingCost(flatRateCents: 495, freeFromCents: 5000);

        $this->assertSame(495, $shipping->for(4999));
    }

    public function testIsFreeWhenSubtotalReachesThreshold(): void
    {
        $shipping = new ShippingCost(flatRateCents: 495, freeFromCents: 5000);

        $this->assertSame(0, $shipping->for(5000));
    }
}
```

A business-rule exception is pure as well, so it lives here too. Tables and UseCases throw it; controllers catch it:

```php
namespace App\Domain\Orders;

use RuntimeException;

final class OutOfStockException extends RuntimeException
{
    public function __construct(public readonly int $productId)
    {
        parent::__construct(sprintf('Product %d is out of stock.', $productId));
    }
}
```

## Forbidden: a calculator that loads its own data

```php
// Forbidden: Cake\ORM in src/Domain, plus a query
namespace App\Domain\Orders;

use Cake\ORM\Locator\LocatorAwareTrait;

final class ShippingCost
{
    use LocatorAwareTrait;

    public function forOrderId(int $orderId): int
    {
        $order = $this->fetchTable('Orders')->get($orderId, contain: ['OrderItems']);

        return $order->total >= 5000 ? 0 : 495;
    }
}
```

The rule can no longer be tested without a database, and the Domain now depends on the ORM. Fix: the caller (a Table, UseCase or controller) loads the order and passes the value in:

```php
$order = $this->Orders->get($id, contain: ['OrderItems']);
$shipping = $shippingCost->forOrder($order);
```

## Checklist

- [ ] No `Cake\ORM`, `Cake\Datasource`, `Cake\Database`, `Cake\Http`, `Cake\Controller` or `Cake\View` import or reference.
- [ ] No Table, query, locator (`fetchTable()`, `TableRegistry`) or `save()`/`delete()`.
- [ ] Entities only as input data; new code takes primitives or value objects.
- [ ] Named after what it decides (`ShippingCost`, `PaymentCalculator`, `RoleRules`), never `*Service`.
- [ ] Tested with `PHPUnit\Framework\TestCase`, without fixtures.
