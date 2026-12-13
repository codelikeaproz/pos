# Phase 10.29O.6B — Refund Database & Backend Foundation

## Status and goal

The backend foundation is implemented. O.6B prepares historical eligibility and persistence for O.6C. It exposes no Refund routes and executes no Refund, cash payout, inventory movement, credit adjustment, or remittance update.

## Baseline and O.6A reconciliation

The starting commit was `af73b6a` with 22 migration files, 285 passing SQLite Feature tests, and 3,080 assertions. The local O.6A design and policy register were preserved. See [[phases/10.29O.6A-refund-business-rules-architecture/CONTEXT]] and [[references/refunds]].

## Database, relationships, and precision

The additive migration creates `refunds`, `refund_items`, and `refund_sequences`. See [[Database Schema]] for field definitions, constraints, and indexes. The Order and its historical O.R., Cashier, Station, totals and product snapshots remain authoritative. The Refund records the actual processor and role, Station, date, scope, reason, and monetary components. Its cash component is an economic amount and does not establish physical cash delivery. Restock quantity defaults to zero. Money and quantity use DECIMAL(12,2), represented in backend calculations as integer centavos and quantity hundredths.

`Refund` belongs to the original Order, Station, and processor and has many Refund Items. `RefundItem` belongs to its Refund and original Order Item. `Order::refunds()`, `OrderItem::refundItems()`, `Station::refunds()`, and `User::processedRefunds()` provide inverse relationships. Restrictive foreign keys protect history from cascades. Order/date, Station/date, date, actor, and original Order Item indexes support future queries. No ordinary record mutation workflow is exposed.

## Identifier and request identity

The sequence assigns `REF-YYYYMMDD-######` using the Manila business date in an open transaction. Its atomic counter is independent of O.R. numbering. Review never allocates a number. A globally unique UUID prevents duplicate persisted request keys. A versioned SHA-256 fingerprint binds the normalized Order, actor, scope, trimmed reason, and numerically sorted Order Item quantities and restock intent. Actual authorized replay, conflicting reuse, and lost-response recovery belong to O.6C. Fingerprint normalized request intent before deriving any selection from mutable eligibility.

## Eligibility and monetary calculations

- `RefundEligibilityService` evaluates the recorded Station, posted order status, historical Order Item quantities and subtotals, recorded Voids, prior Refunds, Credit Payments, and remittance context. It fails explicitly if recorded amounts and quantities disagree.
- Remaining quantity equals purchased less voided less previously refunded. Refund status is derived independently of the original Order or payment status. A fully voided Order has no eligible quantity or amount.
- The stored line subtotal and Void adjustments determine the gross basis. Original unit price and product snapshots come from Order Items. The calculation uses no current Product or Station price.
- The proposed Senior Discount preview apportions the stored discount by historical gross value, distributing remainder cents by largest remainder and ascending Order Item ID. Cumulative floor allocation across quantity slices preserves the final cent. A discounted historical partial Void requires review. Discounted previews remain policy-gated.
- Credit previews reduce unpaid outstanding first, then calculate a possible return of retained collections. Prior economic adjustments and returned collections are included. Paid Credit cash, remitted Cash, MISC and partial Void policy remain gated.

## Authorization and API

Active Admin users can review globally. Active Manager and Accounting users can review only the recorded Order Station, even if the original cashier has transferred. The shared Station scope returns 404 for a foreign record and 409 for a missing Station. Other roles and inactive users receive 403. No public read-only route was added while access policy remains under review. The internal service conveys technical eligibility separately from policy restrictions and grants no payout authority.

## Transaction strategy and readiness

O.6C must revalidate the authenticated actor under lock, then lock Customer for Credit, Order, and Order Items in stable order. Read prior adjustments after acquiring the locks. Lock Station before inventory balances, in Item ID order, for approved restock. Allocate the number and persist the adjustment and inventory effects atomically. Review Void, Credit Payment, reporting, and remittance dependencies before enabling writes. Obtain operational policy decisions on Cashier and Accounting authority, payout funding and handover, remitted Cash, collected Credit, MISC, Senior allocation, and Void interaction. See the complete decision register in [[references/refunds]].

## Migration and automated verification

Fresh migrations ran under the SQLite and isolated MySQL Feature suites. The MySQL 8.0.46 upgrade applied only the new migration to a populated pre-O.6B schema. Full row comparisons preserved the original Order and O.R., historical Order Item, Credit Payment, Customer, and Product fixtures. The three new tables started empty. Four concurrent MySQL connections received distinct same-day Refund numbers. The review tests check that calculation and eligibility leave financial and inventory tables and both sequences untouched.

| Check | Result |
| --- | --- |
| SQLite Feature suite | 293 passed, 3,174 assertions |
| Isolated MySQL 8.0.46 Feature suite | 292 passed, 3,169 assertions, one existing SQLite-specific Item Code collision test skipped |
| PHP Pint and Git whitespace check | Passed |
| Graphify | 2,431 nodes, 6,858 edges, 143 communities |

## Roadmap

Next is **10.29O.6C — Refund Processing & Inventory Integration**. O.6D covers UI and receipt printing, O.6E reporting and reconciliation, and O.6F security and final verification. Audit Logs are O.7A–O.7F, Error Handling and System Logs are O.7G–O.7K, and release preparation is O.8A–O.8D. BIR Phase 10.30 remains on hold.
