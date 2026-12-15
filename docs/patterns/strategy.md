# Strategy: loan rules for each kind of equipment

**Member:** Ng Wei Hong (Member D). **Module:** 8. Equipment Loan and Return.

## The problem

Rackets and balls are tracked items. Each one has a code, a student may hold at most 2, specific items are reserved and must come back, and late or damaged returns count against the student. Shuttlecocks and other consumables are counted by quantity: stock goes down as soon as they are requested, and they are never returned. Every loan step (counting what is available, reserving, handing over, taking back, releasing) differs between the two. Without the pattern, each step in `LoanService` would need an `if ($equipment->is_tracked)` branch.

## Class diagram

```mermaid
classDiagram
    direction TB
    class LoanPolicyStrategy {
        <<interface>>
        +available(Equipment equipment) int
        +countsTowardLimit() bool
        +needsReturn() bool
        +reserve(EquipmentLoan loan, Equipment equipment, int quantity) void
        +collect(LoanLine line) void
        +receive(LoanLine line, string condition, string note) bool
        +release(LoanLine line) void
    }
    class TrackedItemStrategy {
        +available(Equipment equipment) int
        +countsTowardLimit() bool
        +needsReturn() bool
        +reserve(EquipmentLoan loan, Equipment equipment, int quantity) void
        +collect(LoanLine line) void
        +receive(LoanLine line, string condition, string note) bool
        +release(LoanLine line) void
    }
    class ConsumableStrategy {
        +available(Equipment equipment) int
        +countsTowardLimit() bool
        +needsReturn() bool
        +reserve(EquipmentLoan loan, Equipment equipment, int quantity) void
        +collect(LoanLine line) void
        +receive(LoanLine line, string condition, string note) bool
        +release(LoanLine line) void
    }
    class LoanPolicy {
        +for(Equipment equipment)$ LoanPolicyStrategy
    }
    class LoanService {
        +request(User student, array wanted, int bookingId) EquipmentLoan
        +cancel(EquipmentLoan loan) void
        +collect(EquipmentLoan loan, User staff) void
        +receive(LoanLine line, string condition, string note) array
        +sweepOverdue() int
    }
    class Equipment {
        +bool is_tracked
        +int stock_quantity
    }
    class EquipmentItem
    class EquipmentLoan
    class LoanLine

    LoanPolicyStrategy <|.. TrackedItemStrategy
    LoanPolicyStrategy <|.. ConsumableStrategy
    LoanPolicy ..> LoanPolicyStrategy : chooses by is_tracked
    LoanService ..> LoanPolicy : for(equipment)
    LoanService ..> LoanPolicyStrategy : each loan step
    TrackedItemStrategy ..> EquipmentItem : reserves items
    ConsumableStrategy ..> Equipment : changes stock
    EquipmentLoan "1" --> "1..*" LoanLine : lines
    LoanLine --> Equipment
```

## Roles in the pattern

| Pattern role | Class | File |
|---|---|---|
| Strategy (interface) | `LoanPolicyStrategy` | `app/Patterns/Strategy/LoanPolicyStrategy.php` |
| Concrete strategies | `TrackedItemStrategy` (per item, counts toward the limit of 2, must come back, a damaged or lost return is an incident), `ConsumableStrategy` (by quantity, stock goes down when reserved, nothing to return) | `app/Patterns/Strategy/` |
| Strategy selection | `LoanPolicy::for()`: `is_tracked` true gives `TrackedItemStrategy`, false gives `ConsumableStrategy` | `app/Patterns/Strategy/LoanPolicy.php` |
| Context | `LoanService`: runs each loan step and hands the equipment-specific part to the strategy | `app/Services/LoanService.php` |
| Other clients | `LoanController` and `getEquipmentAvailability` use `available()` | `app/Http/Controllers/` |

## How it runs

1. A student asks for 2 rackets and 1 shuttlecock tube. `LoanService::request()` opens a transaction.
2. For each line it calls `LoanPolicy::for($equipment)->reserve(...)`. Rackets go to `TrackedItemStrategy`, which locks and reserves 2 free items by code. Shuttlecocks go to `ConsumableStrategy`, which locks the row and checks the stock.
3. At the counter, `collect()` hands items over. At return, `receive()` reports whether the line was an incident, and `LoanService` bans repeat offenders through the `createRestriction` web service.

A new kind of equipment, such as items with a deposit, needs one new strategy class and one line in `LoanPolicy::for()`.
