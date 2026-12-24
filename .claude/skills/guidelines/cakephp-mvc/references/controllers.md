# Controllers and Commands

A controller action only orchestrates and responds. Commands follow the same rules for the console.

**Allowed**: read the request, authorize, call finders, Table methods or a UseCase, and respond (`set`, Flash, `redirect`, serialization). It may declare what to load: `contain` (method or `contain:` argument) and `limit:` on `find('list')`.

**Forbidden**: filtering, ordering and joining (`where`/`conditions:`, `orderBy`/`order:`, `matching`, `select`, `groupBy`, `having`, joins…), which go in a finder; transactions; business rules; writing to more than one Table.

## Correct: the CRUD that bake generates

`bin/cake bake controller Articles` output is valid as it is. It loads through `find()`, `get()` and `paginate()`, and only declares what to load:

```php
public function index()
{
    $query = $this->Articles->find()
        ->contain(['Users']);
    $articles = $this->paginate($query);

    $this->set(compact('articles'));
}

public function view($id = null)
{
    $article = $this->Articles->get($id, contain: ['Users', 'Tags']);
    $this->set(compact('article'));
}

public function add()
{
    $article = $this->Articles->newEmptyEntity();
    if ($this->request->is('post')) {
        $article = $this->Articles->patchEntity($article, $this->request->getData());
        if ($this->Articles->save($article)) {
            $this->Flash->success(__('The article has been saved.'));

            return $this->redirect(['action' => 'index']);
        }
        $this->Flash->error(__('The article could not be saved. Please, try again.'));
    }
    $users = $this->Articles->Users->find('list', limit: 200)->all();
    $tags = $this->Articles->Tags->find('list', limit: 200)->all();
    $this->set(compact('article', 'users', 'tags'));
}
```

A filtered list calls a finder and paginates it:

```php
public function published()
{
    $articles = $this->paginate($this->Articles->find('published')->contain(['Users']));

    $this->set(compact('articles'));
}
```

## Forbidden: a fat action, refactored

```php
// Forbidden: builds the query, opens a transaction and applies a business rule
public function archiveStale()
{
    $this->request->allowMethod(['post']);
    $this->Articles->getConnection()->transactional(function (): void {
        $stale = $this->Articles->find()
            ->where(['Articles.published' => false, 'Articles.modified <' => DateTime::now()->subMonths(6)])
            ->orderBy(['Articles.modified' => 'ASC'])
            ->all();
        foreach ($stale as $article) {
            $article->archived = true;
            $this->Articles->saveOrFail($article);
        }
    });

    return $this->redirect(['action' => 'index']);
}
```

Fix: the rule (what "stale" means), the query and the write move to the Table; the action reads, delegates and responds.

```php
// src/Controller/ArticlesController.php
public function archiveStale(): ?Response
{
    $this->request->allowMethod(['post']);
    $count = $this->Articles->archiveStale();
    $this->Flash->success(__('{0} articles archived.', $count));

    return $this->redirect(['action' => 'index']);
}

// src/Model/Table/ArticlesTable.php
public function archiveStale(): int
{
    return $this->updateAll(
        ['archived' => true],
        ['published' => false, 'modified <' => DateTime::now()->subMonths(6)],
    );
}
```

When the work spans several Tables with side effects (a checkout: orders, payments, stock, an email), or saves one Table and then emails, enqueues, dispatches an event or writes a file, the action calls a UseCase instead. See `usecases.md`.

## Commands

A Command reads console input, delegates to a Table method or a UseCase, and writes output. It has the controller's restrictions.

```php
class ArchiveStaleArticlesCommand extends Command
{
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $count = $this->fetchTable('Articles')->archiveStale();
        $io->success(sprintf('%d articles archived.', $count));

        return static::CODE_SUCCESS;
    }
}
```

## Known limitation: Collection methods named like query methods

`ArchitectureTest` matches method names, not types. `groupBy` is also a `Cake\Collection` method, so grouping a result set in a controller is flagged even though no SQL is built:

```php
// Flagged by controllers-do-not-build-queries
$byAuthor = $this->Articles->find('published')->contain(['Users'])->all()->groupBy('user.username');
```

Fix: group in a finder with `formatResults()`, or in the view layer (template or Helper):

```php
// src/Model/Table/ArticlesTable.php
public function findGroupedByAuthor(SelectQuery $query): SelectQuery
{
    return $query
        ->contain(['Users'])
        ->formatResults(fn(CollectionInterface $results) => $results->groupBy('user.username'));
}

// Controller
$byAuthor = $this->Articles->find('published')->find('groupedByAuthor')->all();
```

The same applies to any Collection call named like a query method: move it into a finder's `formatResults()` or into the view layer.

## Checklist

- [ ] Every query goes through a finder; the action adds at most `contain` and `limit:` on `find('list')`.
- [ ] No `where`, `orderBy`, `matching`, `select`, `groupBy`, `having` or join, as a method or as a named argument.
- [ ] No `transactional()`, `getConnection()` or `ConnectionManager`.
- [ ] At most one Table written; several Tables, or a save followed by an email, queue, event or file, go through a UseCase.
- [ ] No calculations or branching on business state; that lives in the Table, a UseCase or `src/Domain`.
- [ ] Baked CRUD left as generated.
- [ ] Commands follow the same rules.
