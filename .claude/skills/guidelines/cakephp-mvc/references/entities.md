# Entities

An Entity is the state and behavior of one record: accessors, mutators, virtual fields, small methods that answer questions about that record, and an explicit `_accessible` list. It works only with the data already loaded into it. It never queries and never reaches another Table.

## Correct: one record's state and behavior

```php
<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $customer_email
 * @property string $status
 * @property array<\App\Model\Entity\OrderItem> $order_items
 * @property array<\App\Model\Entity\Payment> $payments
 * @property-read int $total Sum of the loaded order items, in cents.
 */
class Order extends Entity
{
    protected array $_accessible = [
        'customer_email' => true,
        'order_items' => true,
    ];

    protected array $_virtual = ['total'];

    protected function _getTotal(): int
    {
        $total = 0;
        foreach ($this->order_items ?? [] as $item) {
            $total += $item->quantity * $item->unit_price;
        }

        return $total;
    }

    protected function _setCustomerEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }
}
```

- `_accessible` lists every field that may be mass-assigned from `newEntity()`/`patchEntity()`. Fields such as `status` stay out and are set explicitly by a Table method.
- A virtual field (`_getTotal()`, exposed through `$_virtual`) derives a value from the record's own fields and loaded associations.
- A mutator (`_setCustomerEmail()`) normalizes a value as it is set.

## Forbidden: an entity that queries

```php
// Forbidden: the entity loads data from another Table
use Cake\ORM\Locator\LocatorAwareTrait;

class Order extends Entity
{
    use LocatorAwareTrait;

    protected function _getPaidAmount(): int
    {
        return (int)$this->fetchTable('Payments')
            ->find('forOrder', orderId: $this->id)
            ->all()
            ->sumOf('amount');
    }
}
```

Every read of `$order->paid_amount` would run a query, and the entity now depends on another Table. Fix: the caller loads the association, and the entity computes from what is loaded:

```php
// In the controller (contain is allowed there)
$order = $this->Orders->get($id, contain: ['OrderItems', 'Payments']);

// In the entity
protected function _getPaidAmount(): int
{
    $paid = 0;
    foreach ($this->payments ?? [] as $payment) {
        $paid += $payment->amount;
    }

    return $paid;
}
```

When the value must come from the database (a count or a sum over many rows), it is a finder on the owning Table, not an entity accessor.

## Checklist

- [ ] `_accessible` is an explicit list of mass-assignable fields.
- [ ] Accessors, mutators and virtual fields use only the record's own fields and loaded associations.
- [ ] No `fetchTable()`, `TableRegistry` or query of any kind in the entity.
- [ ] Rules that span several records or Tables live in a Table, a UseCase or `src/Domain`, not in the entity.
