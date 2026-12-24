# Function Design Standards

## Rules

1. **Contained size and single responsibility (SRP)**. Each method must "do exactly what its name indicates". 10-15 lines is a metric to detect more than one responsibility; if there is only one, size does not matter

2. **Impeccable naming**. Method names are verbs that precisely describe the action

3. **Minimum necessary signature**. 0-3 parameters is ideal. If exceeded, group them in a `readonly` value object with a proper name. Use named arguments at call sites when they clarify (`find('byCustomer', customerId: 5)`)

4. **Avoid configuration parameters**. No boolean flags that change behavior. Prefer specific methods (`show()`/`hide()`, `switchToReadMode()`/`switchToWriteMode()`)

5. **Optional parameters in moderation**. Maximum one; if avoidable, better

6. **Simple control flow**. Guard clauses for edge cases, exit early; reduce indentation and cyclomatic complexity

7. **Readable conditions**. Abstract combined boolean expressions into explanatory variables or methods (`$isOnSale = ...`). Prefer affirmative conditions. Avoid `else`

8. **Separate control flow and business logic**. Extract iterations and branches; delegate calculations to dedicated methods or objects

9. **Prefer declarative style when it improves readability**. `array_map`, `array_filter` or Cake's `collection()` with judgment; it is not dogma

10. **Encourage pure functions**. Avoid side effects when possible. Pure rules live in `src/Domain`

11. **Apply CQS**. Commands mutate state and return `void`. Queries return a value and do not mutate. Known exception: an insert that returns the new id or entity

12. **Balance performance and readability**. Optimize only when necessary

13. **No docblocks that restate the signature**. Types live in the signature. A docblock is allowed only where PHPStan needs it (`@return list<Order>`, `@param array<string, mixed> $options`)

14. **Immutable collections**. Avoid mutating shared arrays with `array_push`, `array_pop`, `array_shift`, `array_splice`. Prefer expressions that return a new array (`[...$items, $item]`, `array_filter`)

15. **Constants close to usage**. Define constants inside the method that uses them

16. **Explicit nullable returns for optional values**. Absence is a nullable return type (`?Order`), never a sentinel (`false`, `0`, `-1`, `''`) and never an untyped `mixed`. PHPStan level 8 forces every caller to handle `null` before using the value. "No results" for a list is an empty array, not `null`. Use `RecordNotFoundException` (`firstOrFail()`, `get()`) when the record must exist for the operation to make sense. Never silence a nullable with `@phpstan-ignore` or a `!` cast; narrow it with a guard clause

## Examples

```php
<?php
declare(strict_types=1);

// Constants:
// WORSE
private const MAXIMUM_RETRIES = 3;

public function fetchWithRetry(string $url): string
{
    // ... uses MAXIMUM_RETRIES far from its definition
}

// BETTER
public function fetchWithRetry(string $url): string
{
    $maximumRetries = 3;
    // ... uses the value right here
}

// Boolean parameters:
// WORSE
public function render(bool $showDetails): string
{
    return $showDetails ? $this->detailed() : $this->summary();
}

// BETTER
public function renderWithDetails(): string {}
public function renderSummary(): string {}

// CQS:
// WORSE - query that mutates state
public function totalWithDiscount(int $percentage): int
{
    $this->appliedDiscount = $percentage;

    return (int)($this->total * (1 - $percentage / 100));
}

// BETTER - command and query separated
public function applyDiscount(int $percentage): void
{
    $this->appliedDiscount = $percentage;
}

public function calculateTotal(): int
{
    return (int)($this->baseTotal * (1 - $this->appliedDiscount / 100));
}

// Optional values:
// WORSE - sentinel
public function customerIdFor(string $email): int|false {}

// BETTER - nullable, checked by the caller
public function customerIdFor(string $email): ?int {}

$customerId = $this->customerIdFor($email);
if ($customerId === null) {
    return $this->redirect(['action' => 'register']);
}
```
