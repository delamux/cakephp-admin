# Deprecated APIs

Use the CakePHP 5 form. The version column is the release that deprecated, renamed or removed the old form; the project's `composer.json` says whether the newer API exists yet (`patch()` needs 5.2, `expr()` needs 5.3).

| Old | Use | Since |
|---|---|---|
| `Cake\I18n\FrozenTime` | `Cake\I18n\DateTime` | 5.0, renamed |
| `Cake\I18n\FrozenDate` | `Cake\I18n\Date` | 5.0, renamed |
| `Cake\ORM\Query` as a finder type | `Cake\ORM\Query\SelectQuery` | 5.0 |
| `Table::query()` | `selectQuery()`, `updateQuery()`, `insertQuery()`, `deleteQuery()` | removed in 5.0 (deprecated 4.5) |
| `$query->order()` | `$query->orderBy()` | 5.0 |
| `$query->group()` | `$query->groupBy()` | 5.0 |
| `$query->newExpr()` | `$query->expr()` | deprecated 5.3 |
| `find('all', ['conditions' => $c])` options array | `find('all', conditions: $c)` named arguments | deprecated 5.0 |
| `get($id, ['contain' => [...]])` | `get($id, contain: [...])` | 5.0 |
| `findX(SelectQuery $query, array $options)` | `findX(SelectQuery $query, int $userId)` typed parameters | 5.0 |
| `$entity->set(['a' => 1, 'b' => 2])` | `$entity->patch([...])` | deprecated 5.2 |
| `$entity->isEmpty('field')` | `$entity->hasValue('field')` | deprecated 5.3 |
| `$table->slugify()` (behavior method on the table) | `$table->getBehavior('Sluggable')->slugify()` | deprecated 5.3 |
| `Form::_execute()` | `Form::process()` | deprecated 5.3 |
| `AbstractMigration` | `Migrations\BaseMigration` | recent `cakephp/migrations` releases for CakePHP 5 |
| `Table::_initializeSchema()` | `$this->getSchema()` inside `initialize()` | removed in 5.0 |

`$entity->set('field', $value)` with a single field stays valid.

## Before and after

```php
<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\I18n\DateTime;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;

class OrdersTable extends Table
{
    // FrozenTime -> DateTime, SelectQuery as the finder type, typed named parameter
    public function findRecent(SelectQuery $query, int $days = 7): SelectQuery
    {
        return $query->where([$this->aliasField('created') . ' >=' => DateTime::now()->subDays($days)]);
    }

    // order() / group() -> orderBy() / groupBy(); newExpr() -> expr()
    public function findStatusSummary(SelectQuery $query): SelectQuery
    {
        return $query
            ->select(['status', 'total' => $query->expr()->add('COUNT(*)')])
            ->orderBy(['status' => 'ASC'])
            ->groupBy(['status']);
    }

    // set([...]) -> patch([...]); isEmpty() -> hasValue()
    public function markPaid(\App\Model\Entity\Order $order): \App\Model\Entity\Order
    {
        if ($order->hasValue('paid_at')) {
            return $order;
        }

        return $order->patch(['status' => 'paid', 'paid_at' => DateTime::now()]);
    }
}
```

Callers use named arguments, not options arrays:

```php
$order = $this->Orders->get($id, contain: ['Customers']);
$orders = $this->Orders->find('ownedBy', userId: $userId)->all();
```

Query-building calls (`orderBy`, `groupBy`, `expr`) belong in Table finders; see `.claude/skills/guidelines/cakephp-mvc/SKILL.md`.

## Other time classes

5.x still ships `Cake\I18n\Time`, but it is a time-of-day class (immutable, based on Chronos). Replace a 4.x `Time` used as a date-time with `DateTime`. `Date` no longer extends `DateTimeInterface`, so do not compare a `Date` with a `DateTime` directly; convert first.

## Finding leftovers

```bash
grep -rnE 'FrozenTime|FrozenDate|AbstractMigration|->newExpr\(|->group\(|->order\(|_execute\(' src tests config
```

Turn on deprecation warnings (`'Error' => ['errorLevel' => E_ALL]` in `config/app.php`) in development to catch the rest.
