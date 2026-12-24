# PHPStan

The target is level 8 with zero errors on `src/`. The CakePHP app skeleton's `phpstan.neon` sets `level: 8`. Do not raise it without agreement.

## Install and configure

The kit installer does not touch `composer.json`, so add the tooling yourself.

```bash
composer require --dev phpstan/phpstan phpstan/extension-installer
```

Also install the CakePHP extension `cakedc/cakephp-phpstan` (pick the release that matches your PHPStan major; its 4.3.0 release requires PHPStan `^2.1`). It teaches PHPStan how `fetchTable('Customers')` resolves to `CustomersTable`:

```bash
composer require --dev cakedc/cakephp-phpstan
```

With `phpstan/extension-installer` it registers itself. Without the installer, include it by hand in `phpstan.neon`:

```neon
includes:
    - vendor/cakedc/cakephp-phpstan/extension.neon
```

Allow the installer plugin when Composer asks:

```json
"config": {
    "allow-plugins": {
        "phpstan/extension-installer": true
    }
}
```

`phpstan.neon`:

```neon
parameters:
    level: 8
    treatPhpDocTypesAsCertain: false
    ignoreErrors:
        -
            identifier: missingType.generics
            reportUnmatched: false
        -
            identifier: missingType.iterableValue
            reportUnmatched: false
    paths:
        - src/
    bootstrapFiles:
        - config/bootstrap.php
```

The two ignored identifiers are the ones the official CakePHP plugins ignore too (`cakephp/debug_kit`'s `phpstan.neon`). Without them a freshly baked app fails: bake writes `@method` tags such as `saveMany(iterable $entities, array $options = [])` on every Table, with untyped arrays. `reportUnmatched: false` keeps PHPStan quiet while the app has no code of that kind yet (no baked Table, no generic `SelectQuery`); other ignores are still reported when unused. Set this up once, when PHPStan is installed; after that the configuration is not touched to silence an error.

On a fresh `cakephp/app` 5.4 skeleton PHPStan also reports `generics.notGeneric` on `src/Application.php`: its `@extends \Cake\Http\BaseApplication<\App\Application>` tag does not match the installed core, where `BaseApplication` is not generic. Delete that one docblock line. `vendor/bin/phpstan analyse` must be green before the first session, because `/task-validate` always runs it.

Add a `stan` script and put it in `check`, so `composer check` runs it:

```json
"scripts": {
    "stan": "phpstan analyse",
    "check": [
        "@test",
        "@cs-check",
        "@stan"
    ]
}
```

Keep the scripts your project already has in `check` and add `@stan` to the list. Run `composer check` (with the project's command prefix) before declaring work done.

## Docblock patterns

| Situation | Pattern |
|---|---|
| Generic array | `@var array<string, mixed>` |
| Typed list | `@var array<int, \App\Model\Entity\Customer>` |
| Parameter | `@param array<string, mixed> $config` |
| Nullable | `@param string\|null $value` |
| Association on a Table | `@property \App\Model\Table\OrdersTable&\Cake\ORM\Association\HasMany $Orders` |
| Behavior on a Table | `@mixin \Cake\ORM\Behavior\TimestampBehavior` |
| Entity field | `@property \Cake\I18n\DateTime $created` |

## Casting framework results

```php
/** @var \App\Model\Entity\Customer $customer */
$customer = $this->Customers->get($id);

/** @var \App\Model\Entity\Customer|null $customer */
$customer = $this->Customers->find('ownedBy', userId: $userId)->first();
if ($customer === null) {
    throw new \Cake\Datasource\Exception\RecordNotFoundException('Customer not found.');
}

/** @var \Cake\Datasource\ResultSetInterface<array-key, \App\Model\Entity\Customer> $customers */
$customers = $this->Customers->find('ownedBy', userId: $userId)->all();
```

## Common fixes

- `get()` returns `EntityInterface`: add the `@var` cast to the concrete entity.
- `first()` is nullable: check for null or cast with `|null`.
- Behavior method not found: add `@mixin` to the Table docblock, and call it through `getBehavior('Name')` on 5.3+.
- Missing array shape: write `array<string, mixed>` or a specific shape.
- Every migration file needs `declare(strict_types=1);`.
- Do not silence with `@phpstan-ignore` to avoid a real null check; fix the type.
- On CakePHP 5.4+, Table generics (`@extends \Cake\ORM\Table<...>`) type `find()` and `get()` results so most `@var` casts become unnecessary.
