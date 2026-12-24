# Tables and Entities

The shape of a Table and an Entity class: what to declare in `initialize()`, how to validate, how to protect mass assignment, and how fields are read and written. Where queries, finders and business methods go is not decided here; read `.claude/skills/guidelines/cakephp-mvc/SKILL.md` and `.claude/skills/guidelines/cakephp-mvc/references/tables-and-finders.md` for that. Finders take typed named parameters and live there.

## Table: initialize, associations, behaviors

```php
<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * @property \App\Model\Table\OrdersTable&\Cake\ORM\Association\HasMany $Orders
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class CustomersTable extends Table
{
    /**
     * @param array<string, mixed> $config
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('customers');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->hasMany('Orders', [
            'foreignKey' => 'customer_id',
            'dependent' => true,
        ]);
    }
```

- Call `parent::initialize($config)` first.
- Declare an association for every foreign key, with `foreignKey` when it is not the conventional name. The owning side is `belongsTo`; the other side `hasMany` or `hasOne`; many-to-many is `belongsToMany` with a join table named by convention.
- Add `@property` for each association and `@mixin` for each behavior so PHPStan and IDEs resolve them.
- A behavior holds persistence logic reused across Tables (timestamps, slugs, tree). It is not a place for business rules.

## Validation: validationDefault

Validation checks the shape of the input: types, lengths, formats, presence.

```php
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('name')
            ->maxLength('name', 255)
            ->requirePresence('name', 'create')
            ->notEmptyString('name');

        $validator
            ->email('email')
            ->requirePresence('email', 'create')
            ->notEmptyString('email');

        return $validator;
    }
```

Add a named validator (`validationRegistration()`) for a second context and select it with `patchEntity($entity, $data, ['validate' => 'registration'])`.

## Rules: buildRules

Rules check state that needs the database, and run on `save()`:

```php
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['email']), ['errorField' => 'email']);
        $rules->add($rules->existsIn(['user_id'], 'Users'), ['errorField' => 'user_id']);

        return $rules;
    }
}
```

Validator for input shape, rules for database-dependent integrity. Do not put a business decision in either.

## Entity: _accessible

`_accessible` lists the fields a request may mass-assign. Be explicit; deny the rest:

```php
<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\I18n\DateTime;
use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property array<\App\Model\Entity\Order> $orders
 */
class Customer extends Entity
{
    /**
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'name' => true,
        'email' => true,
        '*' => false,
    ];
}
```

- Never `'*' => true`: it lets a request set `id`, role flags or any future column.
- Do not list fields the server owns (`id`, `created`, `modified`, status set by an operation).
- `@property` every column and association, typed.

## Accessors, mutators, virtual fields

```php
    // Mutator: runs on set. protected, prefixed _set, typed.
    protected function _setEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    // Accessor / virtual field: runs on get. protected, prefixed _get.
    protected function _getFullName(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
    }
```

- Inside an accessor for field `x`, read the raw value with `$this->_fields['x']`, not `$this->x`, to avoid calling the accessor recursively.
- A virtual field is not stored; list it in `$_virtual` to include it in `toArray()`/JSON, or in `$_hidden` to exclude a stored field.
- Accessors and mutators work on the one record's own data. Querying or reaching another Table belongs elsewhere; see `.claude/skills/guidelines/cakephp-mvc/references/entities.md`.

## Date and time types

In Cake 5 date columns hydrate to `Cake\I18n\DateTime` (date and time) and `Cake\I18n\Date` (date only). Both are immutable.

```php
/** @property \Cake\I18n\DateTime $published_at */
/** @property \Cake\I18n\Date $birthday */

$deadline = $order->created->addDays(30);   // new instance; $order->created is unchanged
$now = DateTime::now();
```

`FrozenTime` and `FrozenDate` are the 4.x names; do not use them (`references/deprecated-apis.md`). In a Table or Entity never use `new \DateTime()` or `date()` for stored values.

## Forbidden

```php
protected array $_accessible = ['*' => true];            // mass-assignment hole
/** @property \Cake\I18n\FrozenTime $created */          // 4.x type
public function findActive(SelectQuery $query, array $options): SelectQuery {}  // array $options
```
