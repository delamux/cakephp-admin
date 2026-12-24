# TDD Cycle with TPP Example

## Full TPP Example in Action

A `PaymentCalculator` in `src/Domain/Orders/` that totals the line prices of an order.

```php
// Navigator (REASON):
// "List of examples to calculate the total:
//  1. Empty list
//  2. List with one price
//  3. List with multiple prices"

// Test 1: Empty list
public function testTotalOfAnEmptyOrderIsZero(): void
{
    $calculator = new PaymentCalculator();

    $total = $calculator->total([]);

    $this->assertSame(0, $total);
}

// Driver (RED): the class does not exist -> minimum to run
final class PaymentCalculator
{
    public function total(array $pricesCents): ?int
    {
        return null;
    }
}

// Test fails (null !== 0)

// Navigator (GREEN): "According to TPP: (nil -> constant)"
// Driver (GREEN):
public function total(array $pricesCents): int
{
    return 0;
}

// Test passes

// Navigator (REFACTOR): "Test passes, now refactor. All clear for now"
// Navigator (RE-EVALUATE): "The next simplest case is: one price"

// Test 2: One price
public function testTotalOfASingleLineIsItsPrice(): void
{
    $calculator = new PaymentCalculator();

    $total = $calculator->total([10000]);

    $this->assertSame(10000, $total);
}

// Test fails (0 !== 10000)

// Navigator (GREEN): "According to TPP: (constant -> scalar) and (unconditional -> if)"
// Driver (GREEN):
public function total(array $pricesCents): int
{
    if ($pricesCents === []) {
        return 0;
    }

    return $pricesCents[0];
}

// Both tests pass

// Navigator (REFACTOR): "Test passes, now refactor. Names are clear"
// Navigator (RE-EVALUATE): "The next case is: multiple prices"

// Test 3: Multiple prices
public function testTotalOfSeveralLinesIsTheirSum(): void
{
    $calculator = new PaymentCalculator();

    $total = $calculator->total([10000, 5000, 2500]);

    $this->assertSame(17500, $total);
}

// Test fails (10000 !== 17500)

// Navigator (GREEN): "According to TPP I have options:
// - (statement -> recursion) - transformation #9
// - (if -> while) - transformation #10
// But PHP has array_sum(), which is simpler and clearer than a loop
// or recursion. Per design-principles: prefer the standard library."

// Driver (GREEN):
public function total(array $pricesCents): int
{
    return array_sum($pricesCents);
}

// All three tests pass

// Navigator (REFACTOR): "Test passes, now refactor.
// The guard clause is gone and the code is expressive. Looks good"
```

## Continuous Refactoring

- Actively identify code smells
- Suggest constant incremental improvements following `.claude/skills/guidelines/design-principles/SKILL.md`
- Propose extracting methods when there is complexity
- Re-run the focused test after every change; run the gate (`composer check`) before finishing
