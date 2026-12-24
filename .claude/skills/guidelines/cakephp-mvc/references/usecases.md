# UseCases

A UseCase is exceptional: a single-Table operation without side effects stays a Table method, even when several entry points call it, and pure rules go in `src/Domain`. Write a UseCase only when:

- **(a) Reused orchestration**: the same operation starts from more than one entry point, and what is reused is orchestration (several steps, several Tables, or side effects).
- **(b) Several Tables with side effects**: a transaction across aggregates, an email, a queue, events, files.
- **Side effects beyond its own Table**: it saves one Table and then emails, enqueues, dispatches an event or writes a file. Otherwise that sequencing would land in the controller.

## Correct: `PlaceOrder`

Checkout touches Orders, Products (stock) and Payments in one transaction and then sends an email. Only `OrdersController::checkout()` calls it, but it coordinates several Tables with side effects.

```php
<?php
declare(strict_types=1);

namespace App\UseCase\Orders;

use App\Mailer\OrderMailer;
use App\Model\Entity\Order;
use App\Model\Table\OrdersTable;
use App\Model\Table\PaymentsTable;
use App\Model\Table\ProductsTable;

final class PlaceOrder
{
    public function __construct(
        private OrdersTable $orders,
        private ProductsTable $products,
        private PaymentsTable $payments,
        private OrderMailer $mailer,
    ) {
    }

    /**
     * @param list<array{product_id: int, quantity: int}> $items
     * @throws \App\Domain\Orders\OutOfStockException When a product runs out; nothing is saved.
     */
    public function execute(string $customerEmail, array $items): Order
    {
        $order = $this->orders->getConnection()->transactional(
            function () use ($customerEmail, $items): Order {
                $prices = $this->products->pricesFor(array_column($items, 'product_id'));
                $this->products->decrementStock($items);
                $order = $this->orders->createWithItems($customerEmail, $items, $prices);
                $this->payments->createPending($order);

                return $order;
            },
        );

        $this->mailer->send('confirmation', [$order]);

        return $order;
    }
}
```

Each call inside the transaction is a single-table method on its own Table (see `tables-and-finders.md`): the UseCase coordinates and builds no query. The email goes out after the commit, so a rolled-back order never sends one. `execute()` receives plain data, never the request, and returns the entity, never a `Response`.

## Registration and injection

```php
// src/Application.php (plus the imports of the App classes below)
use Cake\ORM\Locator\TableContainer;

public function services(ContainerInterface $container): void
{
    $container->delegate(new TableContainer());

    $container->add(OrderMailer::class);
    $container->add(PlaceOrder::class)
        ->addArgument(OrdersTable::class)
        ->addArgument(ProductsTable::class)
        ->addArgument(PaymentsTable::class)
        ->addArgument(OrderMailer::class);
}
```

`TableContainer` (CakePHP 5.3+) builds any `*Table` class as `fetchTable()` would; if the project also enables auto-wiring with `ReflectionContainer`, delegate `TableContainer` first. A Command receives the UseCase through its constructor (`public function __construct(private PlaceOrder $placeOrder, ?CommandFactoryInterface $factory = null)`), registered with `$container->add(ImportOrdersCommand::class)->addArgument(PlaceOrder::class)->addArgument(CommandFactoryInterface::class)`. A controller action receives it as a typed argument:

```php
// src/Controller/OrdersController.php
public function checkout(PlaceOrder $placeOrder): ?Response
{
    $this->request->allowMethod(['post']);
    try {
        $order = $placeOrder->execute(
            (string)$this->request->getData('customer_email'),
            (array)$this->request->getData('items'),
        );
    } catch (OutOfStockException) {
        $this->Flash->error(__('Some products are no longer in stock.'));

        return $this->redirect(['action' => 'cart']);
    }
    $this->Flash->success(__('Order {0} placed.', $order->id));

    return $this->redirect(['action' => 'view', $order->id]);
}
```

## A UseCase with a port

Uploading an avatar stores the file in S3 and saves its key on the user. The UseCase depends on a port, never on the AWS SDK:

```php
<?php
declare(strict_types=1);

// src/UseCase/Port/ImageUploadPort.php
namespace App\UseCase\Port;

interface ImageUploadPort
{
    /**
     * Stores the image and returns its public key.
     *
     * @throws \App\UseCase\Port\ImageUploadFailed When the storage rejects the file.
     */
    public function upload(string $localPath, string $contentType): string;
}
```

```php
<?php
declare(strict_types=1);

// src/UseCase/Users/ChangeAvatar.php
namespace App\UseCase\Users;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use App\UseCase\Port\ImageUploadPort;

final class ChangeAvatar
{
    public function __construct(private UsersTable $users, private ImageUploadPort $images)
    {
    }

    public function execute(int $userId, string $localPath, string $contentType): User
    {
        $key = $this->images->upload($localPath, $contentType);

        return $this->users->changeAvatar($userId, $key);
    }
}
```

```php
<?php
declare(strict_types=1);

// src/Infrastructure/S3/S3ImageUploadAdapter.php
namespace App\Infrastructure\S3;

use App\UseCase\Port\ImageUploadFailed;
use App\UseCase\Port\ImageUploadPort;
use Aws\Exception\AwsException;
use Aws\S3\S3Client;

final class S3ImageUploadAdapter implements ImageUploadPort
{
    public function __construct(private S3Client $client, private string $bucket)
    {
    }

    public function upload(string $localPath, string $contentType): string
    {
        $key = 'avatars/' . bin2hex(random_bytes(16));
        try {
            $this->client->putObject([
                'Bucket' => $this->bucket,
                'Key' => $key,
                'SourceFile' => $localPath,
                'ContentType' => $contentType,
            ]);
        } catch (AwsException $e) {
            throw new ImageUploadFailed($e->getMessage(), previous: $e);
        }

        return $key;
    }
}
```

`ImageUploadFailed` is a small exception class next to the port (`final class ImageUploadFailed extends RuntimeException`). Bind the port to its adapter in `Application::services()` and register the UseCase with its Table and the port:

```php
$container->add(S3Client::class, fn () => new S3Client(Configure::read('S3.client')));
$container->add(ImageUploadPort::class, S3ImageUploadAdapter::class)
    ->addArgument(S3Client::class)
    ->addArgument(Configure::read('S3.bucket'));
$container->add(ChangeAvatar::class)
    ->addArgument(UsersTable::class)
    ->addArgument(ImageUploadPort::class);
```

- The adapter translates vendor failures (`AwsException`) into an exception the port declares, so no AWS type reaches the UseCase.
- Tests of `ChangeAvatar` pass an in-memory `ImageUploadPort` that records the uploads; only the adapter needs a test against S3 (or a local S3-compatible server).
- `ArchitectureTest` rule `core-does-not-import-infrastructure` fails if `src/UseCase` or `src/Domain` imports `Aws\…` or `App\Infrastructure\…`.
- Mailers and queued jobs do not need a port: Cake already abstracts them.

## Forbidden: a UseCase that reads the request and builds queries

`public function execute(ServerRequest $request): Response` that calls `$this->products->find()->where(['Products.id IN' => $ids])` reads the request, builds a query and returns a `Response`. Fix: the controller extracts the data and passes typed arguments; the UseCase calls finders and Table methods (`pricesFor()`, `decrementStock()`) and returns the `Order`.

## Counter-example: one Table, no side effects

A `PublishArticle` UseCase that only loads one article, sets `published` and saves it coordinates nothing. Make it a Table method, even if a controller and a command both call it:

```php
// src/Model/Table/ArticlesTable.php
public function publish(Article $article): Article
{
    $article->published = true;
    $article->published_at = DateTime::now();
    $this->saveOrFail($article);

    return $article;
}
```

If publishing must also email the subscribers, `PublishArticle` is justified: its `execute()` calls `$this->articles->publish($article)`, then `$this->mailer->send('published', [$article])`.

## Before CakePHP 5.3: no `TableContainer`

Fetch the Tables inside the UseCase with `LocatorAwareTrait` and inject only the rest; register it with `$container->add(PlaceOrder::class)->addArgument(OrderMailer::class)`:

```php
final class PlaceOrder
{
    use LocatorAwareTrait;

    private OrdersTable $orders; // ProductsTable and PaymentsTable the same way

    public function __construct(private OrderMailer $mailer)
    {
        $this->orders = $this->fetchTable('Orders');
    }
}
```

## Checklist

- [ ] Justified: reused orchestration, several Tables with side effects, or a save followed by side effects beyond its own Table.
- [ ] `final class VerbNoun` in `src/UseCase/<Area>/`; no `Service` in the name.
- [ ] Constructor dependencies (Tables via `TableContainer`, or `fetchTable()` before 5.3), registered in `Application::services()`, injected as a typed action argument or Command constructor argument.
- [ ] One public `execute(...)` with typed, already-extracted data; returns an entity or a small `readonly` result, never a `Response`.
- [ ] Calls finders and Table methods; builds no query; never reads the request or the session.
- [ ] External I/O (storage, payments, third-party APIs) through a port in `src/UseCase/Port/`; no vendor SDK or `App\Infrastructure` import.
- [ ] Side effects outside the database (email, queue, files) run after the commit.
