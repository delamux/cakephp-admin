# Inside-Out TDD Development

Follow the TDD cycle defined in `.claude/skills/guidelines/xp-tdd-practices/SKILL.md` for each layer. For naming, fixtures and the mocks policy, see `.claude/skills/guidelines/testing-standards/SKILL.md`.

## Development Flow

Always develop from the inside out:

```
Domain -> Entity / Table -> UseCase -> Controller / Command -> Template
```

This ensures:
- Pure business logic first
- No premature framework decisions
- Testable from the core
- Clear dependency flow: each layer only depends on the ones already built

## Layer Progression

```
1. Domain (src/Domain)
   -> TDD cycle per rule or calculator; plain PHPUnit, no database

2. Entity and Table (src/Model)
   -> TDD cycle per virtual field, finder, method, validation rule
   -> Table tests use fixtures and the real test database

3. UseCase (src/UseCase), only when "When a UseCase is justified" in .claude/skills/guidelines/cakephp-mvc/SKILL.md applies
   -> TDD cycle against real Tables and fixtures; EmailTrait for mail

4. Controller / Command
   -> HTTP or console integration tests for the critical paths

5. Template
   -> No direct test; covered by controller assertions and /task-qa
```

## Unit Tests

### Domain layer

Pure unit tests with no dependencies, no fixtures.

```php
final class PaymentCalculatorTest extends \PHPUnit\Framework\TestCase
{
    public function testAppliesPercentageDiscountToTheSubtotal(): void
    {
        $calculator = new PaymentCalculator();

        $total = $calculator->totalWithDiscount([10000, 10000], discountPercent: 10);

        $this->assertSame(18000, $total);
    }
}
```

### Entity layer

Extends `Cake\TestSuite\TestCase`; builds the entity in memory.

```php
public function testOrderTotalSumsItsItems(): void
{
    $order = new Order(['items' => [new OrderItem(['price' => 100, 'quantity' => 2])]]);

    $this->assertSame(200, $order->total);
}
```

## Integration Tests

### Tables

Real fixtures and real queries; assert the business fact the finder guarantees.

```php
public function testFindPublishedExcludesDrafts(): void
{
    $slugs = $this->fetchTable('Articles')->find('published')->all()->extract('slug')->toList();

    $this->assertSame(['first-article'], $slugs);
}
```

### UseCases

Real Tables from the test database; emails through `EmailTrait`.

```php
public function testPlacesTheOrderAndEmailsTheCustomer(): void
{
    $order = $this->placeOrder->execute('ana@example.com', [['product_id' => 1, 'quantity' => 2]]);

    $this->assertNotNull($this->fetchTable('Orders')->get($order->id));
    $this->assertMailSentTo('ana@example.com');
}
```

### Controllers

```php
public function testCheckoutRedirectsWhenTheOrderIsPlaced(): void
{
    $this->enableCsrfToken();
    $this->enableSecurityToken();

    $this->post('/orders/checkout', ['customer_email' => 'ana@example.com', 'items' => [['product_id' => 1, 'quantity' => 1]]]);

    $this->assertRedirectContains('/orders/view/');
}
```

## Mocks Policy

### Never mock
- Tables, the ORM or the database connection
- Entities or Domain classes
- Mailers (use `EmailTrait`)

### Stubs only on
- External ports a UseCase depends on: HTTP clients, third-party payment or shipping APIs

```php
public function testMarksThePaymentAsFailedWhenTheGatewayDeclines(): void
{
    $gateway = $this->createStub(PaymentGateway::class);
    $gateway->method('charge')->willReturn(GatewayResult::declined());
    $useCase = new ChargeOrder($this->fetchTable('Payments'), $gateway);

    $payment = $useCase->execute(orderId: 1);

    $this->assertSame('failed', $payment->status);
}
```

Any other mock: ask the user first.

## TDD Cycle per Layer

For each layer, follow the 5-step cycle:

0. **REASON** - Identify the cases for the current layer, start with the simplest
1. **RED** - Write one failing test for the simplest case
2. **GREEN** - Implement the minimum code, follow TPP
3. **REFACTOR** - Clean up while keeping tests green
4. **RE-EVALUATE** - Mark done, pick the next simplest, repeat until the layer is complete, then move outward
