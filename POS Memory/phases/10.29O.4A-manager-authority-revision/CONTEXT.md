# Phase 10.29O.4A — Manager Role and Authority Revision

## Status and baseline

Authority foundation implemented on the pulled baseline `23b53fb`, which completed O.3 Cashier Report summaries and includes O.1 POS keyboard navigation and O.2 Cashier Report transaction coverage. The pre-change SQLite feature suite passed 257 tests and 2,485 assertions. The previous O.3 evidence recorded 257 tests on SQLite and MySQL and 15 frontend/Electron tests.

## Goal and superseded proposal

The earlier read-only Product, Price, and Production proposal is superseded. A Manager should be able to cover authorized operational duties in their assigned Station during a staffing absence, using their own account. Stage the expansion by module. See [[references/manager-authority]] for the current and target matrices, supported staff lifecycle, Product and Customer effects, and the decision register.

## Role, Station and account rules

Admin retains system-wide authority and manages Admin and Manager appointments. Manager stays assigned to one Station. The explicit target subordinate allowlist is Cashier, Accounting, Production, and Costing. Manager staff endpoints still enforce same-Station Cashiers, protect administrative and foreign accounts, and retain the real actor’s own profile/password workflow. Staff actions recheck the target’s role and Station under lock so a concurrent reassignment or promotion cannot leave a stale authorization decision. Client-supplied role, Station and actor values do not widen authority. The protected workspace and shared route metadata continue to reflect current API access.

## Existing authorization and rollout

| Area | Current | Later work |
| --- | --- | --- |
| User Management | Cashier Management is scoped before search, sort and pagination. Station and cashier role are server-controlled for writes. Lifecycle/status and password edits preserve account history and revoke affected tokens. | O.4B validates proposed subordinate roles, retains the own-Station scope and protected accounts, reuses the staff workspace. |
| Product and Price | Manager has the authorized POS catalog. Administration modules stay with the existing role gates. Product identity is global; the price and shortcut belong to a Station. | O.4C covers the approved Product and price operations once global write and self-approval policies are settled. |
| Production | Production recorder owns their drafts; Costing confirms Station submissions. Shared locks, validation and inventory movements protect posting. | O.4C covers Manager’s own drafts and eligible confirmations, with separate decisions for self-confirmation, takeover and notifications. |
| Accounting | Credit Monitoring and payment history use assigned Station. Manager can remit eligible sales. Payable global credit capacity remains available for POS. Manager Customer management requires an assigned Station, and creation uses the standard global credit limit. | O.4D adds authorized Station payments and Daily Reading access. Decide any additional global Customer rights independently. |
| Reporting and print | Manager’s authorized Cashier Report includes Manager-performed sales and supports print. Manager has a scoped Sales Report export endpoint; its React export action is hidden. Daily Reading access and printing are for Admin and Costing. | O.4E reconciles navigation, authorized export/print actions, and Pending Production plus Active Cashiers on Dashboard. |

The endpoint inventory lists controller actions, runtime roles, Station and field boundaries, tests and rollout status. The frontend inventory records actual components, shared dialogs, action controls and Station behavior. [[references/manager-authority-matrix]]

## Historical attribution and financial security

Manager POS checkout records the authenticated Manager as the Cashier actor for the Order and keeps the recorded Station. Tests pass a foreign Station and Cashier through the request and verify recorded attribution and the Cashier Report result. Production recorder, confirmer, Product request actors, remittance actor and Credit Payment actor use their existing recorded fields. Manager never changes roles for substitution.

Existing orders, credits, discounts, MISC, O.R. sequences, price snapshots, stock movements, remittance and reports use the existing database schema and transaction code. The O.4A code changes touch role policy, staff authorization, and existing Customer master safeguards. No migration is needed.

## Decisions and next phase

O.4C must settle global Product writes, Product self-approval, Production self-confirmation with a supervisory reason, draft takeover, and notification delivery. O.4D must settle any extra global Customer authority and the Station management display. The reason field and any associated change belong to O.4C if approved. Phase 10.30 BIR remains on hold.

Next is **10.29O.4B — Manager User Management**, after review of this foundation. Manager still cannot invoke the dedicated Product, Price, Production, Credit Payment, or Daily Reading routes.

## Verification and gaps

| Check | Result |
| --- | --- |
| SQLite Feature suite | 263 passed, 2,525 assertions |
| Focused Manager authorization on SQLite and isolated MariaDB | 25 passed and 160 assertions on each before adding the mirrored Station B assertions, which passed in the final Feature runs |
| Full isolated MariaDB 10.4.32 suite | 262 passed, one Spoilage incident-date failure, 2,522 assertions |
| Frontend/Electron | 15 passed |
| TypeScript, Electron production build and Pint | Passed |
| Graphify | 3,055 nodes, 7,417 edges, 187 communities |

An isolated rerun reproduced the existing Spoilage backdate failure. Local MariaDB has `explicit_defaults_for_timestamp=0` and creates `spoilages.spoiled_at` with `ON UPDATE CURRENT_TIMESTAMP`. Updating the generated Spoilage number overwrites the stored backdate. The migration and Spoilage write path are outside this phase. The focused Manager suite passed on this same engine. Earlier MySQL 8 and concurrency evidence is historical. Physical printing and live Manager takeover remain pending.
