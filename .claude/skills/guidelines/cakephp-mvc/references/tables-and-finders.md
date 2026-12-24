# Tables and Finders

The Table owns one database table: every query on it, its validation and application rules, its behaviors and associations, and every business operation that touches only that Table. Nothing outside the model filters, orders or joins.

## Finders with typed named parameters

A finder is `find<Name>(SelectQuery $query, <typed parameters>): SelectQuery`. Its parameters are typed and named, and it returns the query so callers can stack more finders, `contain` or paginate it.

```php
<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;

class ArticlesTable extends Table
{
    public function findPublished(SelectQuery $query): SelectQuery
    {
        return $query
            ->where(['Articles.published' => true])
            ->orderBy(['Articles.published_at' => 'DESC']);
    }

    public function findOwnedBy(SelectQuery $query, int $userId): SelectQuery
    {
        return $query->where(['Articles.user_id' => $userId]);
    }

    public function findTagged(SelectQuery $query, string $tag): SelectQuery
    {
        return $query->matching('Tags', fn(SelectQuery $tags) => $tags->where(['Tags.slug' => $tag]));
    }
}
```

Callers pass the parameters by name and stack finders:

```php
$this->Articles->find('ownedBy', userId: $userId);
$this->Articles->find('published')->find('tagged', tag: 'releases')->contain(['Users']);
```

## Validation and application rules

`validationDefault()` checks the shape of the incoming data; `buildRules()` checks what needs the database (uniqueness, existing foreign keys). Both live in the Table.

```php
public function validationDefault(Validator $validator): Validator
{
    $validator
        ->requirePresence('title', 'create')
        ->notEmptyString('title')
        ->maxLength('title', 255);

    return $validator;
}

public function buildRules(RulesChecker $rules): RulesChecker
{
    $rules->add($rules->isUnique(['slug']));
    $rules->add($rules->existsIn('user_id', 'Users'));

    return $rules;
}
```

## Single-table business operations

An operation that changes only this Table is a method on it. When it writes more than once, the method opens its own transaction. Saving an entity together with its associations (`$this->save($order, ['associated' => ['OrderItems']])`) is a single-table operation too: the Table owns its associations, and `save()` is already atomic.

```php
<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Domain\Orders\OutOfStockException;
use Cake\Database\Expression\QueryExpression;
use Cake\ORM\Table;

class ProductsTable extends Table
{
    /**
     * @param list<array{product_id: int, quantity: int}> $items
     */
    public function decrementStock(array $items): void
    {
        $this->getConnection()->transactional(function () use ($items): void {
            foreach ($items as $item) {
                $updated = $this->updateAll(
                    [new QueryExpression(sprintf('stock = stock - %d', $item['quantity']))],
                    ['id' => $item['product_id'], 'stock >=' => $item['quantity']],
                );
                if ($updated === 0) {
                    throw new OutOfStockException($item['product_id']);
                }
            }
        });
    }

    /**
     * @param list<int> $productIds
     * @return array<int, int> Product id => unit price in cents.
     */
    public function pricesFor(array $productIds): array
    {
        return $this->find('list', valueField: 'price')
            ->where(['Products.id IN' => $productIds])
            ->toArray();
    }
}
```

The exception aborts the transaction and reaches the caller. A calculation that needs no database (a discount, a shipping cost) is not written inline here: it is a `src/Domain` class the Table calls (see `domain.md`).

## Forbidden: a Table that reaches for HTTP or the session

```php
// Forbidden: the finder reads the current request
public function findMine(SelectQuery $query): SelectQuery
{
    $userId = Router::getRequest()?->getSession()->read('Auth.id');

    return $query->where(['Articles.user_id' => $userId]);
}
```

Fix: the controller reads the request and passes a typed parameter to `findOwnedBy()`:

```php
$this->Articles->find('ownedBy', userId: $userId);
```

The same goes for emails, queued jobs, events and files: a Table never sends, enqueues, dispatches or writes them. An operation that saves and then has one of those side effects is a UseCase, even when it touches one Table: the UseCase calls the Table method, then the side effect (see `usecases.md`). A single-Table method without side effects stays here, however many entry points call it.

## Checklist

- [ ] Every query is a finder or a Table method; nothing outside the model filters, orders or joins.
- [ ] Finders take typed named parameters (no `array $options`) and return `SelectQuery`.
- [ ] Data shape in `validationDefault()`, database-backed rules in `buildRules()`.
- [ ] A business operation that touches only this Table is a method here, inside its own transaction when it writes more than once.
- [ ] No email, queue, HTTP request or session access in the Table.
- [ ] Pure calculations live in `src/Domain`, not inline in the Table.
