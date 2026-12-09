# Phase 10.29O.4F — Manager Authority & Security Verification

## Status and baseline

Final verification of the approved O.4A–O.4E Manager scope. The current local worktree includes the prior phases and transaction authority safeguards. They were preserved. No commit, push or deployment was part of this phase.

## Approved authority and endpoint audit

The Manager remains an assigned-Station administrator and uses their own authenticated identity. Backend and frontend authority were reviewed against the 16-module workspace. The final allowed and denied capability evidence is in [[references/manager-authority-verification]]. The endpoint catalog in [[references/manager-authority-matrix]] lists HTTP methods, controller actions, scopes, protected paths and coverage. Current approved capabilities and unresolved target policies are in [[references/manager-authority]].

## Station isolation and User Management

Station authority comes from the authenticated account and protects list filters, counts, details, writes, reports and exports. Missing Station yields HTTP 409 for scoped operations. Foreign protected records return HTTP 404. The four subordinate roles are Cashier, Accounting, Production and Costing. Manager staff writes protect Admin, Manager and foreign targets and recheck the locked target. The worktree safeguards extend the locked Manager authorization check to staff, Customer, POS checkout, void, Spoilage, and remittance writes. Station transfer revokes the previous token. Historical Orders retain their recorded actor and Station.

## Product, Price, Production and inventory

Station prices, pending request scope, peer approvals, Production draft ownership, peer confirmation and variance rules retain the approved boundaries. Canonical Production rules and runtime both require an active positive Station Price for each submitted line at confirmation. The confirmed quantity and actual confirmer drive Inventory Movements. Submission stays inventory-neutral. The Manager is only a confirmation recipient when they recorded the Production.

## Customers, payments and reporting

Station Customer outstanding is separate from POS global available credit. Manager cannot change the global Credit Limit. Manager payments use the shared immutable transaction, retain the original Cashier and preserve POS global credit consistency. Payment history refresh handles uncertain responses. No automatic retry or durable idempotency is implemented. Sales, Daily Reading, Cashier Report and Excel use original authorized sale records. Accounting collection totals include eligible Manager payments by recorded Station.

## Read-only local database audit

Local MariaDB 10.4.32 reported 1 Station, 6 users, 4 items, 8 Prices, 4 Station balances, 3 Orders, 10 OrderItems, 3 Production records with 11 lines, and 21 Inventory Movements. There were 0 Customers, Credit Payments, Spoilage records, and remitted Orders in this development database. The checked orphan, duplicate active Price, negative stock, invalid Station, Production finalization and duplicate posting counts were zero. Checks against empty populations provide no historical evidence for those populations.

All 22 repository migrations appear in the local ledger. The ledger also retains 2026_12_02_230000_reconcile_item_approval_columns and 2026_12_03_000000_add_production_date_to_item_deliveries from the prior migration consolidation. The audit changed no data or ledger rows. Clean disposable MariaDB migrations and an in-place data-bearing upgrade are separate checks.

## Test and live evidence

Both full backend suites passed with 275 tests and 2,903 assertions each, on in-memory SQLite and isolated MariaDB 10.4.32. All 15 frontend tests, TypeScript, the Electron production build, Pint and the Git whitespace check passed. A clean migration ran in the disposable MariaDB schema. Graphify refreshed the code graph to 3,156 nodes and 7,664 edges.

### Concurrent MariaDB requests

Independent connections used the real HTTP application pipeline and shared fixture data. The probe held the relevant write lock until the competing requests blocked, then checked HTTP status, persisted balances and effects after both completed. All 19 scenarios passed. Statuses below are unordered for scenarios with competing writers.

| Scenario | HTTP results | Persisted outcome |
| --- | --- | --- |
| Cash checkout with insufficient combined stock | 201 / 422 | One Order and one unit left from five. |
| Cash checkout with sufficient stock | 201 / 201 | Two Orders and three units left from ten. |
| Cross-Station Credit checkout | 201 / 422 | Global Customer outstanding ₱480.00. |
| Manager and Accounting payment on same debt | 201 / 409 | One ₱80.00 payment attributed to the actual authorized actor. |
| Concurrent O.R. issuance | 201 / 201 | Distinct adjacent O.R. numbers. |
| Price write and checkout at stale price | 201 / 409 | Local price changed to ₱25.00, foreign price stayed ₱20.00, stale checkout did not post. |
| Credit void and payment | 200 / 409 | The void and Customer balance stayed consistent. |
| Repeated full void | 200 / 409 | Inventory was restored once. |
| Full void and remittance | 200 / 409 | Void succeeded and remittance did not post. |
| Duplicate Production confirmation | 200 / 409 | One stock movement attributed to the actual confirmer. |
| Concurrent first Production stock postings | 200 / 200 | One seven-unit balance and two movements. |
| Manager and Costing Price writes | 201 / 201 | One active selling price. |
| Manager payment and cross-Station Credit checkout | 201 / 201 | Global Customer outstanding ₱430.00. |
| Admin promotion and Manager staff edit | 200 / 404 | The protected promoted account stayed active. |
| Admin staff transfer and Manager staff edit | 200 / 404 | The transferred account stayed active. |
| Manager Station transfer during payment | 409 | No payment posted. |
| Manager Station transfer during checkout | 409 | No Order posted. |
| Manager deactivation during payment | 403 | No payment posted. |
| Manager role change during payment | 403 | No payment posted. |

### Native Electron, printing and export

The isolated Windows Electron walkthrough passed for all six roles, account switching between both Manager Stations, and the missing-Station experience. All 16 Manager modules opened. The dashboard displayed four tiles per row at 1920 × 1080 and 1366 × 768, and two per row at 1024 × 640. The walkthrough exercised pending Product creation and peer approval, Station Price creation and historical activation, Production draft submission and peer confirmation, regular Credit and Credit MISC settlement, subordinate creation and role reassignment, and POS Cash and Credit checkout with receipt preview. Cashier Report, Daily Reading and the Cash receipt reached the Electron print dispatch. POS keyboard access was exercised in the same run. At 1024 × 640, the sidebar scrolled, KPI text fit, the Sales Report table fit or scrolled within its container, and the User Management, Production and Credit Payment dialogs fit within the window.

The worksheet was downloaded and read back with the selected Station and local Order. The foreign Order was absent. Daily Reading Refresh and intercepted printing matched the authorized Station, date range and fixture totals. Excel and print used disposable output. Physical devices were outside the walkthrough.

### Final acceptance classification

- **A — Approved implementation complete.** The current Manager policy is implemented and verified at the application and database layers.
- **B — Full employee substitution incomplete.** The open supervisory policies below require approval.
- **C — Deployment readiness pending.** Physical printing, backup restoration, a data-bearing legacy upgrade rehearsal and stakeholder rollout acceptance remain open.

## Outstanding policies and operations

Global Product edits and direct approved Product creation, Product self-approval, Production self-confirmation, draft takeover, Manager global Customer credit-limit changes and broader notification policy require separate approval. Deployment still requires stakeholder acceptance, a verified backup restore, any applicable legacy upgrade rehearsal, workstation rollout and rollback checks, and physical printer validation. BIR 10.30 remains on hold.
