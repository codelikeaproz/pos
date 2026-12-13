# Phase 10.29O.6C.4 — Complete Refund Eligibility & Inventory Restoration

## Status, baseline, and policy

The expanded backend is implemented and verified in isolation. It builds on O.6C.3's 305 SQLite tests and 304 MySQL tests with one SQLite-only skip. The new capability defaults off and requires `APP_ENV=testing` and `REFUNDS_COMPLETE_ELIGIBILITY_TESTING=true`. The existing debt and cash funding flags continue to apply independently.

Admin can work across Stations. Active Managers remain scoped to the original Order Station. Accounting has assigned-Station review and Cashiers have their own assigned-Station history. Operational payout funding, eligible actors, handover evidence, reconciliation, Senior Discount and MISC policies, and returned Product disposition still require approval.

## Capability matrix

| Scenario | Isolated backend behavior |
| --- | --- |
| Regular Cash and Cash MISC before remittance | Eligible recorded net amount, pending unremitted-cash payout, original Order held until applicable payout is confirmed. |
| Regular Cash and Cash MISC after remittance | Separate accounting-funded payout. Original remittance and unrelated Cash are preserved. |
| Credit and Credit MISC, including collected Credit | Debt first against the remaining balance. Any remainder uses the separate funding and confirmation path. Original Credit Payments remain historical and payout confirmation does not restore additional Credit. |
| Historical Senior Discount, including MISC | Allocate the recorded discount proportionally by historical line subtotal, distribute remainders by line ID, and calculate each partial slice as the change in cumulative entitlement. Full and repeated partial Refunds reconcile to the original net amount. |
| Existing eligible Partial Void on a regular sale | Verify recorded Void quantities and amounts and refund the remainder. Ordinary Void loses access once a Refund posts. |
| Fully voided, discounted Partial Void, or MISC Void | Rejected. Existing workflows cannot create either discounted Partial Void or MISC Void. Inconsistent history requires review. |
| Stock disposition | Default zero. Positive restock within refunded quantity is accepted for an active, approved Product when its current Unit matches its historical Unit. No price is required. |

## Historic amounts and API

The later changes to a Product name, price, availability, or approval do not alter historical refund value. Monetary amounts use integer centavos and quantities use hundredths. The original Order, O.R., historical MISC reference and metadata, original recorded discount, Cash tender, Credit Payments, Void history, and remittances remain intact.

The existing POST contract still uses `idempotency_key`, `reason`, and `scope`. A PARTIAL request selects Order Item IDs and quantities with optional restock quantities. A FULL request selects every remaining line and can optionally include Order Item IDs and their restock quantities without overriding refund quantities. Positive restock is part of the normalized request fingerprint. Matching retries return the original Refund and movement links. Conflicting retries return 409. The history response exposes the original O.R., MISC reference, refunded, restocked and non-restocked quantities, plus the movement ID where applicable. Existing payout status and confirmation endpoints continue to apply.

## Atomic restock and lock order

The Refund transaction locks the actor, Customer when applicable, original Order, and Order Items. For positive restock it then takes the original Station lock, locks balances and Products by Item ID, creates a missing balance under the Station lock, and writes the number, Refund, lines, any payout obligation, stock updates, and `REFUND_RESTOCK` movements atomically. Ordinary Void takes a shared lock on the Station after the Order lock to coordinate with these stock writes. The movement references the Refund Item, original Order Item, actual actor, and original Station balance.

Unit comparison ignores casing through the existing Product normalizer. No unit conversion, product activation, price creation, or software certification is performed. Zero restock writes no movement or stock adjustment. Unsaleable returns do not produce a duplicate negative inventory movement. No migration or package was needed.

## Verification and next phase

| Check | Result |
| --- | --- |
| SQLite Feature suite | 309 passed, 3,466 assertions |
| Fresh isolated MySQL Feature suite | 308 passed, 3,461 assertions, one existing SQLite-specific test skipped |
| MySQL concurrency | Passed new probes for competing discounted residuals, MISC payments and remittance, Refund replay and stock writes, first stock row, Manager transfer, and payout replay. Prior Cash Refund versus Partial Void also ran with expanded eligibility. |
| PHP Pint and Git whitespace | Passed |
| Graphify | 2,599 nodes, 7,232 edges, 144 communities |

Next is O.6D — Refund UI & Receipt Printing. O.6E covers report presentation and financial reconciliation, and O.6F covers security and final verification. Audit Logs O.7A–O.7F, System Error Logs O.7G–O.7K, and release verification O.8A–O.8D stay scheduled. BIR 10.30 remains on hold. This milestone does not authorize operational deployment.
