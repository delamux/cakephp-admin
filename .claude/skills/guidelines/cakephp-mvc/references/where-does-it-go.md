# Where Does It Go?

The word "Service" is banned: no `src/Service` folder and no `*Service` class. Every class is named after what it does, and every piece of code goes to the layer that owns it.

## The decision list

| The code is… | It goes in… |
|---|---|
| A pure rule | `src/Domain/<Area>/` (a calculator, a value object, a rule class) |
| About one Table, with no side effects beyond persisting it | A method or finder on that Table, even when several entry points call it |
| Persistence behavior reused across Tables | A Behavior in `src/Model/Behavior` |
| Writes to several Tables, has side effects, or is reused orchestration (reading from several Tables through finders in a controller is fine) | A UseCase in `src/UseCase/<Area>/<VerbNoun>.php` (criteria: "When a UseCase is justified" in `.claude/skills/guidelines/cakephp-mvc/SKILL.md`) |
| A save followed by an email, a queued job, an event or a file, even on one Table | A UseCase that calls the Table method, then the side effect |
| A call to a vendor SDK or third-party API (storage, payments, SMS, external APIs) | A port (interface) in `src/UseCase/Port/` and its adapter in `src/Infrastructure/<Vendor>/`, bound in `Application::services()` |

"Reused" means reused orchestration: several steps, several Tables, or side effects. A single-Table operation without side effects stays a Table method when two controllers or a controller and a command call it; the Table method is already reusable. A single-Table operation with side effects beyond persisting its own Table is a UseCase; otherwise the sequencing would land in the controller.

The other Cake homes:

| The code is… | It goes in… |
|---|---|
| Input that does not go through the ORM (a contact or search form) | A Form in `src/Form` |
| An email | A Mailer in `src/Mailer` |
| A cross-cutting controller concern, never business | A Component in `src/Controller/Component` |
| Formatting or markup for display | A Helper in `src/View/Helper` |
| A view fragment that loads its own data | A Cell in `src/View/Cell` |

## Worked example: splitting a service class

A legacy class mixes four kinds of code. `ArchitectureTest` fails it with `no-service`:

```php
// src/Service/OrderService.php — forbidden
class OrderService
{
    use LocatorAwareTrait;

    public function recentFor(string $customerEmail): SelectQuery
    {
        return $this->fetchTable('Orders')->find()
            ->where(['Orders.customer_email' => $customerEmail])
            ->orderBy(['Orders.created' => 'DESC']);
    }

    public function shippingCost(int $subtotalCents): int
    {
        return $subtotalCents >= 5000 ? 0 : 495;
    }

    public function slugify(EntityInterface $entity): void
    {
        $entity->set('slug', Text::slug($entity->get('title')));
    }

    public function checkout(string $customerEmail, array $items): Order
    {
        // stock, order and payment in one transaction, then the confirmation email
    }
}
```

Classify each method by what it does, not by who calls it:

| Method | What it is | Where it goes |
|---|---|---|
| `recentFor()` | A query on one Table | `OrdersTable::findRecentFor(SelectQuery $query, string $customerEmail)`, called as `find('recentFor', customerEmail: $email)` |
| `shippingCost()` | A pure rule | `App\Domain\Orders\ShippingCost::for()` (see `domain.md`) |
| `slugify()` | Persistence behavior used by Articles, Products and Tags | `SluggableBehavior`, added in each Table's `initialize()` |
| `checkout()` | Several Tables with side effects | `App\UseCase\Orders\PlaceOrder::execute()` (see `usecases.md`) |

The Behavior:

```php
<?php
declare(strict_types=1);

namespace App\Model\Behavior;

use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Behavior;
use Cake\Utility\Text;

class SluggableBehavior extends Behavior
{
    protected array $_defaultConfig = [
        'field' => 'title',
        'slug' => 'slug',
    ];

    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $config = $this->getConfig();
        $entity->set($config['slug'], Text::slug((string)$entity->get($config['field'])));
    }
}

// In ProductsTable::initialize()
$this->addBehavior('Sluggable', ['field' => 'name']);
```

Then delete `src/Service/OrderService.php`, point every caller at the new homes and run `ArchitectureTest`.

## Common misplacements

| Symptom | Move it to |
|---|---|
| `where`/`orderBy`/`matching` in a controller or command | A finder on the Table |
| `transactional()` in a controller or command | A Table method (one Table) or a UseCase (several Tables) |
| A controller saving two different Tables | A UseCase |
| Arithmetic or branching on business state in a controller | `src/Domain`, or a Table method when it is about one Table |
| A UseCase that loads and saves one Table, with no side effects | A method on that Table |
| `fetchTable` or `TableRegistry` in a template or Helper | A finder called by the controller, or a Cell |
| `Cake\ORM` or a query in `src/Domain` | Plain values or entities passed in; the Table or UseCase loads and saves |
| An email or a queued job sent from a Table | A UseCase that calls the Table method, then sends or enqueues it |
| A controller that saves and then sends an email | A UseCase, even when only one Table is saved |

## Checklist

- [ ] Each method of a service class is classified by what it does and moved to its layer.
- [ ] No new `src/Service` folder and no class named `*Service`.
- [ ] A UseCase only for reused orchestration, several Tables with side effects, or a save followed by side effects beyond its own Table; a single-Table method without side effects stays on the Table.
- [ ] `ArchitectureTest` is green; legacy files left for later are in `ALLOWED`, each with a reason.
