---
name: template-patterns
description: This skill should be used when writing or reviewing a CakePHP 5 template, layout, Element, Cell or Helper, a form ("Form->control"), an escaped value ("h()"), a delete link ("postLink"), a translated string ("__()"), a view block, pagination controls, or when files match templates/**, src/View/**.
---

# Template Patterns

Templates present data; they never fetch it or decide business rules. In CakePHP, DRY rules the view layer: the framework gives every repeated piece of view code a home (Element, Helper, Cell, layout, FormHelper template), so a template holds only what is unique to its page. The layer rule (no queries in templates or Helpers, Cells may call finders) lives in `.claude/skills/guidelines/cakephp-mvc/references/views.md`; this guideline covers how to write the templates themselves. All examples are CakePHP 5.x and PHP 8.2+. For screen design (anatomy, states, tables) see `.claude/skills/ui-ux-patterns/SKILL.md`.

## Non-Negotiable Rules

1. Templates render; no queries, no business rules.
2. Forms are built with the FormHelper, never hand-written inputs.
3. Every echoed value is escaped with `h()` unless a Helper already produced safe markup.
4. Destructive actions are POST links with a confirmation, never a GET link.
5. DRY: view code is never copy-pasted. Repeated markup is an Element, repeated formatting or markup building is a Helper method, a fragment that loads its own data is a Cell, the page frame is a layout, and repeated form markup is a FormHelper template.
6. Every visible string goes through `__()`.
7. Fields added dynamically are unlocked for FormProtection.
8. Pagination controls appear only when there is more than one page.

## 1. Thin templates

A template shows what the controller set. Rules about the domain are computed elsewhere: an Entity virtual field, a Helper, or a view variable set by the controller.

Correct:

```php
<?php /** @var \App\Model\Entity\Order $order */ ?>
<p><?= h($order->status_label) ?></p>
<p><?= $this->Price->cents($order->total) ?></p>
```

Forbidden:

```php
<?php if ($order->total > 10000 && $order->customer->orders_count > 5 && !$order->paid): ?>
    <p>VIP discount pending</p>
<?php endif; ?>
```

Fix: the rule becomes a method or virtual field (`$order->is_vip_discount_pending`) or a Domain class; the template only tests the resulting flag. Presentation branching (show a message when a list is empty) is fine.

## 2. Forms with the FormHelper

`create()` opens the form (and adds the CSRF and FormProtection fields), `control()` renders label, input and error for one field, `button()` renders the submit, `end()` closes the form.

Correct:

```php
<?= $this->Form->create($article) ?>
<fieldset>
    <legend><?= __('Edit article') ?></legend>
    <?= $this->Form->control('title') ?>
    <?= $this->Form->control('status', ['options' => $statuses]) ?>
</fieldset>
<?= $this->Form->button(__('Save')) ?>
<?= $this->Form->end() ?>
```

Forbidden:

```php
<form method="post" action="/articles/edit/<?= $article->id ?>">
    <input type="text" name="title" value="<?= $article->title ?>">
    <input type="submit" value="Save">
</form>
```

Hand-written forms lose CSRF protection, validation errors, escaping and type-based input selection. Option lists (`$statuses`) are set by the controller.

## 3. Escape every value

`h()` on every value that is echoed and not produced by a Helper. Helpers that build markup (`Html`, `Form`, `Number`) escape their own inputs.

Correct:

```php
<h2><?= h($article->title) ?></h2>
<?= $this->Html->link($article->author->name, ['action' => 'view', $article->id]) ?>
```

Arguments passed to Helpers are not wrapped in `h()`: `Html->link()` escapes its title by default, so `h()` there would escape twice.

Forbidden:

```php
<h2><?= $article->title ?></h2>
```

User-entered text printed raw is a stored XSS hole.

## 4. Destructive actions are POST links with confirmation

`postLink()` builds a small form that submits by POST, so the request carries the CSRF token and a crawler or prefetch cannot trigger it. The `confirm` option asks first. Use the controller's `allowMethod(['post', 'delete'])` on the receiving action.

Correct:

```php
<?= $this->Form->postLink(
    __('Delete'),
    ['action' => 'delete', $article->id],
    ['confirm' => __('Delete "{0}"?', $article->title)],
) ?>
```

Forbidden:

```php
<a href="/articles/delete/<?= $article->id ?>">Delete</a>
```

## 5. DRY: Elements, Helpers and Cells

CakePHP is built around DRY, and the view layer is where duplication grows fastest. The second copy of a piece of view code is the signal to extract it. The Rule of Three in `.claude/skills/guidelines/xp-tdd-practices/SKILL.md` is for inventing a new abstraction; in views the framework already provides the abstraction, so the second copy is enough.

| What repeats | Where it goes | Why |
|---|---|---|
| Markup, with the data passed in | Element (`templates/element/`) | No data of its own |
| Formatting a value or building a piece of markup | Helper method (`src/View/Helper`) | Reusable presentation logic, unit-testable |
| A fragment that must load its own data | Cell (`src/View/Cell`) | Calls a finder; see `views.md` |
| The page frame (head, navigation, footer) | Layout and view blocks (section 6) | One frame for every page |
| The structure shared by a group of pages | `$this->extend('/Common/view')` | The child template fills the parent's blocks |
| Wrapper markup around every form control | FormHelper templates (`config/app_form.php`) | Configured once, not repeated per field |

### Markup → Element

Forbidden: the same markup copied into two templates.

```php
<?php // templates/Articles/index.php, and again in templates/Users/view.php ?>
<article class="card">
    <h3><?= $this->Html->link($article->title, ['controller' => 'Articles', 'action' => 'view', $article->id]) ?></h3>
    <p><?= h($article->summary) ?></p>
</article>
```

Correct: one Element, rendered wherever the fragment appears. Everything it prints arrives as a variable.

```php
<?php
/**
 * templates/element/articles/card.php
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Article $article
 */
?>
<article class="card">
    <h3><?= $this->Html->link($article->title, ['controller' => 'Articles', 'action' => 'view', $article->id]) ?></h3>
    <p><?= h($article->summary) ?></p>
</article>
```

```php
<?php foreach ($articles as $article): ?>
    <?= $this->element('articles/card', ['article' => $article]) ?>
<?php endforeach; ?>
```

### Formatting → Helper method

Forbidden: the same expression repeated across templates; changing the currency or the format means hunting every copy.

```php
<?= $this->Number->currency($order->total / 100, 'EUR') ?>
```

Correct: one Helper method (`PriceHelper` in `.claude/skills/guidelines/cakephp-mvc/references/views.md`), loaded once in `AppView` so every template has it:

```php
// src/View/AppView.php
public function initialize(): void
{
    parent::initialize();
    $this->addHelper('Price');
}
```

```php
<?= $this->Price->cents($order->total, 'EUR') ?>
```

### Form wrappers → FormHelper templates

Forbidden: hand-wrapping every control in every form.

```php
<div class="field"><?= $this->Form->control('title') ?></div>
<div class="field"><?= $this->Form->control('body') ?></div>
```

Correct: declare the wrapper once; `control()` then renders it for every field (set `inputContainerError` too when fields with errors need the same wrapper).

```php
// src/View/AppView.php, in initialize()
$this->addHelper('Form', ['templates' => 'app_form']);

// config/app_form.php
return [
    'inputContainer' => '<div class="field {{type}}{{required}}">{{content}}</div>',
];
```

### Self-loading fragment → Cell

```php
<?= $this->cell('RecentArticles', [3]) ?>
```

Forbidden: an Element that queries (`fetchTable`, `->find(`) to get its own data. If a fragment needs data the page does not have, it is a Cell, and the Cell calls a finder.

## 6. Layouts and view blocks

A layout holds the page frame; a template fills named blocks. `start()`/`end()` capture content into a block, `fetch()` prints it, and `append()` adds to it.

Correct:

```php
<?php // templates/Articles/view.php ?>
<?php $this->assign('title', h($article->title)); ?>
<?php $this->start('sidebar'); ?>
    <?= $this->element('articles/related', ['article' => $article]) ?>
<?php $this->end(); ?>

<?php // templates/layout/default.php ?>
<title><?= $this->fetch('title') ?></title>
<main><?= $this->fetch('content') ?></main>
<aside><?= $this->fetch('sidebar') ?></aside>
```

Forbidden: repeating the page frame (head, navigation, footer) in every template instead of a layout, or building a block with string concatenation in the template.

## 7. Translate visible text

Every string a person reads goes through `__()` (or `__n()` for plurals), including button labels, titles, confirmations and flash text set in templates.

Correct:

```php
<h1><?= __('Orders') ?></h1>
<p><?= __n('{0} item', '{0} items', $count, $count) ?></p>
```

Forbidden:

```php
<h1>Orders</h1>
```

Never concatenate translated fragments; use placeholders (`__('Hello {0}', h($name))`).

## 8. FormProtection and dynamic fields

When FormProtection is enabled, the submitted fields must match the ones the form declared. A field that JavaScript adds, removes or changes at runtime will be rejected unless it is unlocked.

Correct:

```php
<?php
$this->Form->unlockField('attachments');
?>
<?= $this->Form->control('title') ?>
```

Forbidden: adding inputs from script to a protected form and leaving them locked; the request fails with a blackhole error. Unlock only the fields that need it, never the whole form.

## 9. Pagination only when needed

`Paginator->total()` returns the number of pages (`null` when unavailable); `hasPage(2)` tells whether there is a second page.

Correct:

```php
<?php if ($this->Paginator->hasPage(2)): ?>
    <nav>
        <?= $this->Paginator->prev('« ' . __('Previous')) ?>
        <?= $this->Paginator->numbers() ?>
        <?= $this->Paginator->next(__('Next') . ' »') ?>
    </nav>
<?php endif; ?>
```

Forbidden: printing controls and a "Page 1 of 1" counter when all rows fit on one page. An equivalent test is `$this->Paginator->total() > 1`.

## Checklist

- [ ] No queries, no domain rules in the template (see `views.md`).
- [ ] Forms use `create/control/button/end`.
- [ ] Every echoed value is `h()`-escaped or comes from a Helper.
- [ ] Delete and other destructive actions use `postLink` with `confirm`.
- [ ] DRY: no view code copied between templates. Repeated markup is an Element, repeated formatting is a Helper method, self-loading fragments are Cells, form wrappers are FormHelper templates.
- [ ] Layouts, blocks and `extend()` instead of repeated page frames and page structures.
- [ ] Every visible string uses `__()`.
- [ ] Dynamic fields are unlocked.
- [ ] Paginator controls are conditional on more than one page.
