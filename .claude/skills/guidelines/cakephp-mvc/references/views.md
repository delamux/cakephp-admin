# Views: Templates, Helpers and Cells

The view layer presents data; it never fetches it. Templates render what the controller set, Helpers hold presentation logic, and a Cell is the one view class that may call finders, because loading its own data is its job in Cake.

| Piece | Location | Does | Never |
|---|---|---|---|
| Template | `templates/` | Renders the variables set by the controller | Queries, `fetchTable`, `TableRegistry` |
| Helper | `src/View/Helper` | Presentation logic: formatting values, building markup | Queries, `fetchTable`, `TableRegistry` |
| Cell | `src/View/Cell` | Loads its own data through finders and renders a fragment | Filtering, ordering or joining itself (it calls finders) |

## Correct: a template that only renders

```php
<?php
/**
 * @var \App\View\AppView $this
 * @var iterable<\App\Model\Entity\Product> $products
 */
?>
<?php foreach ($products as $product): ?>
    <h2><?= h($product->name) ?></h2>
    <p><?= $this->Price->cents($product->price) ?></p>
<?php endforeach; ?>
<?= $this->cell('RecentArticles', [3]) ?>
```

## Correct: a Helper that formats

```php
<?php
declare(strict_types=1);

namespace App\View\Helper;

use Cake\View\Helper;

/**
 * @property \Cake\View\Helper\NumberHelper $Number
 */
class PriceHelper extends Helper
{
    protected array $helpers = ['Number'];

    public function cents(int $cents, string $currency = 'USD'): string
    {
        return $this->Number->currency($cents / 100, $currency);
    }
}
```

## Correct: a Cell that loads its own data

```php
<?php
declare(strict_types=1);

namespace App\View\Cell;

use Cake\View\Cell;

class RecentArticlesCell extends Cell
{
    public function display(int $limit = 5): void
    {
        $articles = $this->fetchTable('Articles')->find('published', limit: $limit)->all();
        $this->set('articles', $articles);
    }
}
```

The Cell calls a finder; the query itself stays in `ArticlesTable::findPublished()`.

## Forbidden: querying from a template or a Helper

```php
<?php // templates/Articles/edit.php — forbidden
$tags = \Cake\ORM\TableRegistry::getTableLocator()->get('Tags')->find('list')->toArray();
?>
```

```php
// src/View/Helper/AuthorHelper.php — forbidden
class AuthorHelper extends Helper
{
    use LocatorAwareTrait;

    public function name(int $userId): string
    {
        return h($this->fetchTable('Users')->get($userId)->username);
    }
}
```

Fix: the controller loads the data and sets it (`$tags = $this->Articles->Tags->find('list', limit: 200)->all();`, or `contain: ['Users']` so the template reads `$article->user->username`). A fragment that appears on many pages and needs its own data becomes a Cell.

## Checklist

- [ ] Templates only render variables set by the controller or a Cell.
- [ ] No `fetchTable`, `getTableLocator`, `TableRegistry` or `->find()` in `templates/` or `src/View/Helper`.
- [ ] Helpers format values and build markup; they never load data.
- [ ] A fragment that loads its own data is a Cell, and the Cell calls a finder instead of building the query.
