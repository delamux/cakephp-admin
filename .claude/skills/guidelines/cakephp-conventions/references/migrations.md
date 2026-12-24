# Migrations

Migrations live in `config/Migrations/` and extend `Migrations\BaseMigration`. `BaseMigration` is the base class in recent `cakephp/migrations` releases for CakePHP 5; `AbstractMigration` is the old Phinx-era name. Check the installed `cakephp/migrations` version in `composer.json` and confirm signatures with Context7 (`/cakephp/migrations`).

## change() when reversible

Use `change()` when every operation can be reversed automatically. Reversible through the Table API: creating or renaming a table, adding or renaming a column, adding an index, adding a foreign key, adding a check constraint.

```php
<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class CreateOrders extends BaseMigration
{
    public function change(): void
    {
        $this->table('orders')
            ->addColumn('customer_id', 'integer', ['null' => false])
            ->addColumn('status', 'string', ['limit' => 20, 'null' => false, 'default' => 'new'])
            ->addColumn('created', 'datetime', ['null' => false])
            ->addIndex(['customer_id'])
            ->addForeignKey('customer_id', 'customers', 'id', ['delete' => 'RESTRICT'])
            ->create();
    }
}
```

Rules for `change()`:

- End with `create()` (new table) or `update()` (existing table). Never `save()`: it cannot tell whether it is creating or updating, so the rollback is wrong.
- When a `change()` method exists, `up()` and `down()` are ignored. Use one style per file.
- An operation that cannot be reversed throws `IrreversibleMigrationException` on rollback. Guard a one-direction step with `if ($this->isMigratingUp())`, or switch to `up()`/`down()`.

## up() and down() when not reversible

Use both when the migration drops or alters data, changes a column type, or runs raw data work:

```php
<?php
declare(strict_types=1);

use Migrations\BaseMigration;

class DropLegacyNotesFromOrders extends BaseMigration
{
    public function up(): void
    {
        $this->table('orders')
            ->removeColumn('legacy_notes')
            ->update();
    }

    public function down(): void
    {
        $this->table('orders')
            ->addColumn('legacy_notes', 'text', ['null' => true, 'default' => null])
            ->update();
    }
}
```

In `up()`/`down()` either `update()` or `save()` works; prefer `update()` and `create()` so the intent is explicit.

## Column and key rules

- State `'null' => false` unless null is intended; nullable by omission is how bad data gets in.
- Foreign key columns are `<singular_table>_id` (`customer_id`).
- Name foreign key constraints when the default would be ambiguous, via the `constraint` option: `['delete' => 'RESTRICT', 'constraint' => 'fk_orders_customer']`. Valid `delete`/`update` values: `SET_NULL` (column must be nullable), `NO_ACTION`, `CASCADE`, `RESTRICT`.
- Index every foreign key column and every column used in a frequent filter; add `['unique' => true]` for uniqueness the database must enforce.
- Table names are `snake_case` plural, columns `snake_case`.
- File name: `YYYYMMDDHHMMSS_PascalCaseName.php`; the class name is the `PascalCaseName` part. Generate with `bin/cake bake migration`.
- Every file starts with `declare(strict_types=1);`.

## Forbidden

```php
// Forbidden: AbstractMigration
class CreateOrders extends AbstractMigration {}

// Forbidden: save() inside change()
public function change(): void
{
    $this->table('orders')->addColumn('status', 'string')->save();
}

// Forbidden: change() for a destructive step that has no automatic reverse
public function change(): void
{
    $this->table('orders')->removeColumn('legacy_notes')->update();
}
```

## Running

```bash
bin/cake migrations migrate
bin/cake migrations rollback
bin/cake migrations status
```

Prefix each with the project's command prefix from `CLAUDE.md`.
