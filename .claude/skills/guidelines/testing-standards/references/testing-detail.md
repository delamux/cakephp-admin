# Testing Detail

## Naming: worse and better

```php
// WORSE - coupled to implementation
public function testCalculateReturns90(): void

// BETTER - describes the business rule
public function testAppliesPercentageDiscountToTheOrderSubtotal(): void
```

## Test schema and bootstrap

Build the schema from the migrations, once per run, in `tests/bootstrap.php`. The migrator only runs unapplied migrations and resets when the migration head differs.

```php
// tests/bootstrap.php (after the framework bootstrap)
use Migrations\TestSuite\Migrator;

(new Migrator())->run();
```

Never write `CREATE TABLE` by hand for tests: it drifts from production.

## Fixtures

A fixture is a class in `tests/Fixture/` with a `$records` array. Do not set values on auto-increment columns, or the sequence stays out of step. Declare the fixtures a test needs with the `$fixtures` property:

```php
<?php
declare(strict_types=1);

namespace App\Test\Fixture;

use Cake\TestSuite\Fixture\TestFixture;

class ArticlesFixture extends TestFixture
{
    public array $records = [
        [
            'title' => 'First Article',
            'slug' => 'first-article',
            'body' => 'First body',
            'published' => true,
            'created' => '2026-01-10 10:00:00',
            'modified' => '2026-01-10 10:00:00',
        ],
        [
            'title' => 'Draft Article',
            'slug' => 'draft-article',
            'body' => 'Draft body',
            'published' => false,
            'created' => '2026-01-11 10:00:00',
            'modified' => '2026-01-11 10:00:00',
        ],
    ];
}
```

Keep fixtures small and shared; load only what the test touches (`'app.Articles'`, `'app.Orders'`). Fixture data is the Arrange step for integration tests: create anything test-specific in the test itself.

## Table tests

Assert a business fact a finder or rule guarantees, not that the ORM works.

```php
<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model\Table;

use App\Model\Table\ArticlesTable;
use Cake\TestSuite\TestCase;

class ArticlesTableTest extends TestCase
{
    protected array $fixtures = ['app.Articles'];

    private ArticlesTable $articles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->articles = $this->fetchTable('Articles');
    }

    public function testFindPublishedExcludesDrafts(): void
    {
        $slugs = $this->articles->find('published')->all()->extract('slug')->toList();

        $this->assertSame(['first-article'], $slugs);
    }

    public function testRejectsAnArticleWithoutTitle(): void
    {
        $article = $this->articles->newEntity(['slug' => 'no-title', 'body' => 'x']);

        $this->assertArrayHasKey('title', $article->getErrors());
    }
}
```

## Domain and Entity tests

A Domain class needs no framework: extend `PHPUnit\Framework\TestCase`, no fixtures, no `fetchTable()` (see `.claude/skills/guidelines/cakephp-mvc/references/domain.md` for a complete example). An Entity test extends `Cake\TestSuite\TestCase` and builds the entity in memory (`new Article([...])`).

## UseCase tests

Real Tables, fixtures, `EmailTrait`. Stub only external ports.

```php
<?php
declare(strict_types=1);

namespace App\Test\TestCase\UseCase\Orders;

use App\Domain\Orders\OutOfStockException;
use App\Mailer\OrderMailer;
use App\UseCase\Orders\PlaceOrder;
use Cake\TestSuite\EmailTrait;
use Cake\TestSuite\TestCase;

class PlaceOrderTest extends TestCase
{
    use EmailTrait;

    protected array $fixtures = ['app.Orders', 'app.OrderItems', 'app.Products', 'app.Payments'];

    private PlaceOrder $placeOrder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->placeOrder = new PlaceOrder(
            $this->fetchTable('Orders'),
            $this->fetchTable('Products'),
            $this->fetchTable('Payments'),
            new OrderMailer(),
        );
    }

    public function testConfirmsByEmailWhenTheOrderIsPlaced(): void
    {
        $order = $this->placeOrder->execute('ana@example.com', [['product_id' => 1, 'quantity' => 2]]);

        $this->assertNotNull($this->fetchTable('Orders')->get($order->id));
        $this->assertMailSentTo('ana@example.com');
        $this->assertMailSubjectContains('Order');
    }

    public function testSavesNothingWhenAProductIsOutOfStock(): void
    {
        $this->expectException(OutOfStockException::class);

        try {
            $this->placeOrder->execute('ana@example.com', [['product_id' => 1, 'quantity' => 9999]]);
        } finally {
            $this->assertSame(0, $this->fetchTable('Orders')->find()->count());
            $this->assertNoMailSent();
        }
    }
}
```

An external port (a payment gateway client) is the one thing you may stub; inject a hand-written fake class or a PHPUnit stub, and never stub a Table.

## Controller tests

`IntegrationTestTrait` dispatches real requests through middleware. Enable tokens before POST, PUT or DELETE so CSRF and form protection pass.

```php
<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

class ArticlesControllerTest extends TestCase
{
    use IntegrationTestTrait;

    protected array $fixtures = ['app.Articles'];

    public function testIndexListsOnlyPublishedArticles(): void
    {
        $this->get('/articles');

        $this->assertResponseOk();
        $this->assertCount(1, $this->viewVariable('articles'));
    }

    public function testAddRedirectsWithAFlashMessageWhenTheArticleIsSaved(): void
    {
        $this->enableCsrfToken();
        $this->enableSecurityToken();
        $this->enableRetainFlashMessages();

        $this->post('/articles/add', ['title' => 'New', 'slug' => 'new', 'body' => 'Body']);

        $this->assertRedirect(['controller' => 'Articles', 'action' => 'index']);
        $this->assertFlashMessage('The article has been saved.');
    }
}
```

Other assertions: `assertResponseContains()`, `assertResponseCode()`, `assertTemplate()`, `assertSession()`. Cover the happy path, a validation failure and an authorization failure; leave every other combination to Table and Domain tests.

## Command tests

```php
class ImportOrdersCommandTest extends TestCase
{
    use ConsoleIntegrationTestTrait;

    protected array $fixtures = ['app.Orders', 'app.Products'];

    public function testImportsOrdersFromTheGivenFile(): void
    {
        $this->exec('import_orders tests/data/orders.csv');

        $this->assertExitSuccess();
        $this->assertOutputContains('Imported 3 orders');
    }
}
```

Use `assertExitError()` and `assertErrorContains()` for failure paths.

Leave edge cases, validation combinations and error details to Table, Domain and UseCase tests.
