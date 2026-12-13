# Phase 10.29O.6C — Refund Processing & Inventory Integration

## Status

Read-only review and internal draft calculation are implemented and verified. The user directed that Refund posting remain disabled pending stakeholder approval, including debt-only Credit adjustments. O.6C stays open for the approved write transaction and inventory integration.

This records the initial review-only checkpoint. The later approval and implementation of the debt-only posting slice are in [[phases/10.29O.6C.1-debt-only-credit-refunds/CONTEXT]].

## Baseline and database

Started at `af73b6a` with the existing local O.6A and O.6B changes. The O.6B baseline was 293 SQLite tests with 3,174 assertions and 292 MySQL tests with 3,169 assertions and one skip. O.6C reuses the existing Refund, Refund Item, and sequence tables. It adds no migrations or packages.

## Read-only API contract

All routes require Sanctum and the Admin, Manager, or Accounting role. Admin can review globally. Manager and Accounting access is based on the original Order's recorded Station, including after Cashier transfer. Foreign records receive 404, missing Station receives 409, and disallowed roles receive 403.

| Endpoint | Response |
| --- | --- |
| `GET /api/orders/{order}/refund-eligibility` | Historical Order and O.R. context, refund status, technical eligibility, policy blocks, remaining money in centavos, quantities in hundredths, and historical lines. Inconsistent historical amounts return 409. |
| `GET /api/orders/{order}/refunds` | Paginated history, newest first, ten results per page. |
| `GET /api/refunds/{refund}` | Historical Refund header and item snapshots. |

History omits internal request identity and fingerprint. No route accepts a Refund submission, inventory disposition, or financial override.

## Full and partial drafts

`RefundDraftCalculator` builds full drafts from all eligible remaining lines and partial drafts from explicitly selected Order Items. It rejects repeated or foreign IDs and invalid quantities. Default restock is zero, and requested restock must be nonnegative, at most two decimals, and no greater than the refunded quantity. Positive restock remains an intent in the draft, without unit compatibility or stock disposition approval. The calculator uses O.6B's exact historical amounts, residual-cent allocation, and proposed Credit split. Drafts do not reserve numbers, record payments, restore inventory, or modify Orders.

## Posting policy and remaining work

Before activating posting, confirm the exact approved debt-only, discounted, post-Void, MISC and payout cases, the processing roles, funding and handover, and eligibility after remittance or Credit collection. The O.6B fingerprint and sequence remain foundations. Authorized replay, unique-key conflict recovery, durable settlement and transactional rollback still need implementation.

Revalidate the actor under transaction lock before locking the Customer for Credit, original Order, and ordered Order Items. Integrate any approved receivable adjustment with global Credit checkout and payment limits. Resolve Void interaction and keep original Credit Payment and remittance records immutable. Before approved restock, check the historical and current unit, lock Station and stock rows in stable order, and write the Refund, item rows, movement, and stock change atomically. Verify contention on independent MySQL connections before enabling writes. These races were outside the read-only slice.

Dashboard, Daily Reading, Sales Report, Cashier Report, Credit Monitoring, and Sale Remittance retain their current calculations. Reconcile affected views and complete O.6C write-path tests before operational deployment. O.6D Refund UI and printing follow approved processing. Audit Logs, System Error Logs and the BIR hold remain as scheduled.

## Verification

| Check | Result |
| --- | --- |
| SQLite Feature suite | 295 passed, 3,216 assertions |
| Disposable MySQL Feature suite | 294 passed, 3,211 assertions, one existing SQLite-specific test skipped |
| PHP Pint and Git whitespace | Passed |
| Graphify | 2,484 nodes, 6,916 edges, 150 communities |

The new tests exercise authenticated eligibility, history and detail, cross-Station denial, no public mutation, historical partial and full calculations, and zero financial or stock writes from drafts. Existing financial regressions passed with the read-only API enabled.
