# Naming

CakePHP maps class, table and template names to each other by convention. A name that follows the convention needs no configuration; one that does not needs `setTable()`, `setEntityClass()` or a custom template path, and is usually a mistake.

## Conventions

| Element | Convention | Example |
|---|---|---|
| Table class | `PascalCase` plural + `Table` | `CustomersTable` |
| Database table | `snake_case` plural | `customers` |
| Entity class | `PascalCase` singular | `Customer` |
| Controller | `PascalCase` plural + `Controller` | `CustomersController` |
| Template directory | `PascalCase` plural | `templates/Customers/` |
| Template file | `snake_case` action name | `index.php`, `add.php` |
| Element | `snake_case` | `templates/element/order_summary.php` |
| Behavior | `PascalCase` + `Behavior` | `SluggableBehavior` |
| Component | `PascalCase` + `Component` | `FlashComponent` |
| Helper | `PascalCase` + `Helper` | `MoneyHelper` |
| Form / Mailer | `PascalCase` + `Form` / `Mailer` | `ContactForm`, `ContactMailer` |
| Foreign key | singular table + `_id` | `customer_id` |
| Join table | both tables plural, alphabetical | `articles_tags` |
| Finder method | `find` + `PascalCase` | `findOwnedBy()` |
| Migration file | `YYYYMMDDHHMMSS_PascalCaseName.php` in `config/Migrations/` | `20260301120000_CreateOrders.php` |

Classes that hold use-case orchestration or pure rules are named after what they do, never `*Service`; see `.claude/skills/guidelines/cakephp-mvc/SKILL.md`.

## Finders

The method is `findOwnedBy()`; the call drops `find` and lower-cases the first letter. Parameters are typed and passed by name:

```php
<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\Table;

class OrdersTable extends Table
{
    public function findOwnedBy(SelectQuery $query, int $userId): SelectQuery
    {
        return $query->where([$this->aliasField('user_id') => $userId]);
    }
}

// Caller: $this->Orders->find('ownedBy', userId: 5)
```

## Inflector

Use `Cake\Utility\Inflector` instead of string functions whenever a name is derived:

```php
<?php
declare(strict_types=1);

use Cake\Utility\Inflector;

Inflector::camelize('order_item');    // OrderItem
Inflector::underscore('OrderItem');   // order_item
Inflector::pluralize('Order');        // Orders
Inflector::singularize('Orders');     // Order
Inflector::tableize('OrderItem');     // order_items
```

## Dates

Use `Cake\I18n\DateTime` and `Cake\I18n\Date`, never `new \DateTime()` or `date('Y-m-d H:i:s')`, so values format, serialize and compare the way the ORM expects.

## Correct and forbidden

```php
// Correct: convention-following names, nothing to configure
class OrderItemsTable extends Table {}   // table order_items, entity OrderItem

// Forbidden: a name that breaks the convention and forces configuration
class OrderItemTable extends Table {}    // singular Table class
class OrdersService {}                   // "Service": name it after what it does
```
