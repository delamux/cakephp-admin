# Naming Standards

## Rules

- Pronounceable in English, without technical abbreviations (abbreviations only in short closures with a reduced scope, e.g. `fn($o) => $o->total`)
- Avoid redundant prefixes/suffixes (`Interface`, `Impl`, `Abstract`)
- Concrete; avoid catch-all words (helper, util, manager, handler) unless the domain requires it. Framework-mandated suffixes are fine: a View helper in `src/View/Helper` is a `*Helper`
- Never `*Service`: name the class by what it does (`PlaceOrder`, `PaymentCalculator`, `ShippingCostEstimator`). Layer placement is in `.claude/skills/guidelines/cakephp-mvc/SKILL.md`
- No type information; the IDE and PHPStan already show it
- No aliases or synonyms for the same concept: one concept, one name (`customer` everywhere, not `client`/`buyer`)
- Combine well with language grammar: `isPaidInvoice()`, `sumOfNumbersIn($expression)`
- Prefer "not" in the name over the negation operator
- Distinguish nouns (classes) from verbs (methods); adjectives only for interfaces (`Payable`)
- Framework suffixes are fixed by Cake (`OrdersTable`, `OrdersController`, `PlaceOrderCommand`); see `.claude/skills/guidelines/cakephp-conventions/references/naming.md`
- Avoid comments if a self-explanatory name is possible
- Constants follow PSR-12 (`UPPER_SNAKE_CASE`); enum cases are `PascalCase`
- Never use an underscore prefix for your own private members
- Avoid magic strings; prefer backed enums for fixed sets of values

## Examples

```php
// WORSE
$d = 42; // days
$usrCtrl = new UsrCtrl();
final class OrderService {}
function getUserInfo(int $id) {}

// BETTER
$daysUntilExpiration = 42;
$userAuthenticator = new UserAuthenticator();
final class PlaceOrder {}
function userFor(int $id): ?User {}
```

```php
// WORSE - magic strings
if ($order->status === 'paid') {}

// BETTER - backed enum
enum OrderStatus: string
{
    case Draft = 'draft';
    case Paid = 'paid';
}

if ($order->status === OrderStatus::Paid) {}
```

```php
// WORSE - negation operator
if (!$invoice->isPaid()) {}

// BETTER - say it with a name
if ($invoice->isUnpaid()) {}
```
