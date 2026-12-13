# Phase 10.29O.6A — Refund Business Rules & Architecture

## Status and goal

Architecture and policy planning complete. The next development direction is Refund Management. The design records confirmed constraints and proposed decisions separately. The canonical design contains the eligibility and authorization matrices, quantity and amount algorithms, Senior allocation, Cash and Credit settlement, MISC boundaries, stock disposition, cash accountability, schema, API, UI, receipt, reporting, transaction strategy, idempotency, future Audit Logs, and decision register. [[references/refunds|Refund Management design]]

## Current baseline and implementation audit

Local `main` started clean and aligned with `origin/main` at `af73b6a`. It includes Phase 10.29O.6 print and Daily Reading changes, saved Station POS shortcuts, and uppercase Product Unit labels. There are 22 migration files. Current Laravel Feature verification passed on SQLite with 285 tests and 3,080 assertions. Earlier MariaDB race tests and Windows printer evidence remain historical.

| Surface | Verified implementation |
| --- | --- |
| Order | `orders` stores `ordered_at`, `station_id`, `cashier_id`, `customer_id`, O.R. and order identifiers, `transaction_type`, payment method, status, original `subtotal_amount`, `discount_amount`, `total_amount`, tender and change. MISC metadata lives on the same Order. Checkout records the original Senior Discount using group counts. |
| Order items and voids | `order_items` stores `item_id`, code, name, unit, `quantity`, `unit_price`, and rounded `subtotal`. `order_item_voids` records `quantity`, `amount`, Order/line IDs, reason and actor/time. Quantities and money use DECIMAL(12,2). `Order::effectiveAmountSql()` returns zero for a full Void and otherwise subtracts recorded void amounts from the stored net charge. |
| Void access and stock | Admin, Manager and Cashier use existing full, single-item or batch Void routes. Manager is rechecked and Station scoped. Cashier can void only their own Order at their Station. Full Void reverses remaining lines. Partial rejects discounted Orders, and all Void paths reject MISC, fully voided Orders, remitted Cash and Credit Orders with payments. The locked Station balance increases through a `VOID` movement. |
| Credit and global balance | `credit_payments` records Order, `amount`, `paid_at` and recording User. Outstanding is net eligible Credit less immutable payments. Admin, Accounting and Manager post payments under existing Station authority. Credit Payment and checkout lock Customer before their competing balance calculation. The saved Customer limit is global. |
| Inventory | `station_items.quantity` is the authoritative Station/Product balance. `inventory_movements` stores signed `quantity_change`, `type`, actor, optional Order Item, and optional reference type/ID. Refund-specific types and relations are proposed. |
| Remittance | Cash eligibility excludes full Voids, and pending Cash uses `remitted_at IS NULL`. The action locks Orders and records `remitted_at` and `remitted_by_id` on them. There is no separate remittance journal or verified cash-on-hand ledger in this path. Credit Payments remain separate from Cash-sale remittance. |
| O.R. workspace and print | Sidebar O.R. lists and opens Order detail for Admin, Manager and Accounting. POS has its own scoped O.R. detail. POS Station transaction detail carries existing Void actions. Receipt printing uses typed Electron IPC and the selected Windows printer. These surfaces can host a future scoped Refund lookup, action and voucher. |
| Reports | Sales Report, Daily Reading and Dashboards aggregate recorded Orders and voids. Cashier Report groups historical item amounts after Void and shows stored Senior Discounts and net Total. Accounting separates credit collections from sales. Refund dates and actors need their own aggregation. |

### Coexistence and implementation gates

The proposal keeps the original sale and independent Void and Refund histories. The shared locked Order coordinates Refund, Void, Credit Payment and Remittance. Before enabling financial writes, reconcile all consumers of effective sale and outstanding balances. Enable only the approved combinations of tender, MISC, payout funding and staff authority. The recommended initial policy holds remitted Cash, collected-Credit cash payouts and MISC until their decisions are confirmed.

## Future acceptance test matrix

| Case | Expected evidence |
| --- | --- |
| A. Full Cash | Refund exactly the eligible net sale and preserve original tender, change, O.R. and historical date. |
| B–C. Partial and repeated partial | Selected quantities and successive top-ups consume a single remaining limit. Full after partial uses only the remainder. |
| D–E. Excess quantity or amount | Reject over-cap, negative, duplicate or foreign lines, arbitrary amount inputs and over-precision with zero side effects. |
| F. Historical Price | Later catalog price, unit or product name changes leave the historical refund basis intact. Unit mismatch blocks proposed stock return where appropriate. |
| G–H. Senior and rounding | Allocate recorded discount once, test equal remainders, fractional units and final centavo residual. Reject unreconcilable legacy records. |
| I–K. Unpaid, partly paid and paid Credit | Verify debt-first split and immutable payment rows. Require approved funding for payout components. |
| L. Global credit | Debt reduction restores available credit across Stations without changing the configured limit or double-crediting payout. |
| M–N. Cash MISC and Credit MISC | Enforce initial denial. If approved later, verify the relevant Cash/Credit rules and preserve original metadata. |
| O–Q. Restock, no restock, mixed | Assert exact balance/movement, no movement on zero, eligibility and original Station. Fail atomically on stock write error. |
| R–S. Earlier Void or Refund | Use only remaining quantities and amounts. Block fully voided/exhausted cases and further Void after a posted Refund. |
| T–U. Unremitted and remitted Cash | Verify eligible payout reduces pending remittance exactly once and remitted payout stays gated on an approved independent source. Completed remittance stays immutable. |
| V–Y. MariaDB races | Run two independent connections for Refund/Refund, Refund/Credit Payment, Refund/full and partial Void, and Refund/Remittance. Pause at the shared Order lock and verify the loser recalculates or rejects. Assert final money, payment, quantity and movement counts. |
| Z. Station and role | Verify Admin scope, assigned Manager and approved Accounting scope, Cashier own-order visibility, missing Station 409, foreign Station 404, and disallowed role 403. |
| Additional MariaDB races | Run Refund/global Credit checkout at different Stations under the Customer lock, Refund/restock versus checkout/Production/Spoilage on the same products, and Manager transfer versus Refund under an actor lock. Verify no deadlock loop, duplicate movement, overpayment or stale authority. |
| Uncertain response | Lose the response after commit, retry the same key, then submit a changed payload with that key. Verify one record, one stock effect and no second payout instruction. Recheck authorization when recovering history. |
| History, session and printing | Reject edits/deletes, suppress stale previews after role or Station changes, validate typed print payloads, and check print cancellation/reprint without financial effects. |
| Reporting and regressions | Cover a refund-only date, same-day and later-day refunds, original Cashier vs processor, one deduction across report and export, pending remittance and gross vs net collections. With no Refunds, baseline totals and behavior reconcile exactly. |

## Implementation roadmap

| Phase | Deliverable |
| --- | --- |
| 10.29O.6A | Refund business rules and architecture |
| 10.29O.6B | Refund database and backend foundation |
| 10.29O.6C | Refund processing and inventory integration |
| 10.29O.6D | Refund UI and receipt printing |
| 10.29O.6E | Refund reporting and financial reconciliation |
| 10.29O.6F | Refund security and final verification |
| 10.29O.7A–O.7F | Audit Logs |
| 10.29O.8A–O.8D | Comprehensive testing and release preparation |
| 10.30 | BIR fiscal compliance, on hold |

Next is **10.29O.6B** after review of the policy decisions that affect schema and authorization. Keep posting disabled until settlement and reporting dependencies are reconciled across later phases.
