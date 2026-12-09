# Phase 10.29O.4C — Manager Production & Costing Operations

## Status and baseline

Implemented on the existing O.4A and O.4B worktree. This phase enables the Manager to cover authorized Production and Costing operations at the assigned Station using the Manager’s own account.

## Manager authority and policy

| Area | Manager authority |
| --- | --- |
| Product catalog | Read approved global Products, active or inactive, and own-Station pending requests. Lists, search, pagination, units and direct reads share the scope. |
| Product creation and approval | Create pending requests with the authenticated Manager and Station. Approve another User’s eligible pending request from the same Station. |
| Shared Product master | Product identity stays global. Direct approved creation, shared field edits, activation, and self-approval remain policy decisions. |
| Station Price | Read own-Station prices, add a selling Price, and activate an eligible historical Price. Historical Orders retain original prices. |
| Production drafts | Create, edit and submit own drafts at the assigned Station. Other recorders’ drafts remain private. A Manager can include its own active pending Product requests in drafts and submissions. |
| Production review and confirmation | Review submitted and finalized Production at the Station. Confirm another recorder’s eligible submitted record. Self-confirmation and draft takeover await policy approval. |

## Production workflow and posting

Drafts and submissions leave stock unchanged. Confirmation verifies state, Station, approved and active Product, reported and current unit compatibility, one active positive Station Price, line quantities and notes for variances. Only the confirmed quantity posts. Zero is valid with the existing variance rules and creates no movement. The existing transaction covers validated quantities, Station stock, one movement per nonzero line, final state and the recorded confirmation notification. Manager writes recheck active role and Station under a User row lock. Confirmation stores the actual Manager and inventory movement actor. Product and Production history retain their stored actor IDs.

## Notifications, shared frontend and session isolation

The shared Product Management, Price and Production pages expose eligible Manager actions with assigned-Station context. The bell and history give the Manager access to personal Production results. Existing active Costing recipients receive submission notices. The original recorder alone receives the confirmation notice. A submission still succeeds when the Station has no active Costing recipient, with the existing warning. Routes keep the existing role and session boundaries.

## Database and MariaDB Spoilage

No migration or new table. A narrow Spoilage update explicitly preserves the existing incident timestamp when assigning the final Spoilage number, because MariaDB can otherwise update the timestamp implicitly.

## Verification

- SQLite Feature suite passed with 269 tests and 2,729 assertions.
- Frontend TypeScript, Electron build and 15 Node tests passed.
- MariaDB 10.4.32 Feature suite passed with 269 tests and 2,729 assertions, including the Spoilage backdate case.
- Four independent-connection InnoDB races observed two blocked requests in each case. Manager and Costing Price writes kept one active Price. Concurrent checkout retained its original snapshot when it won, and its stale retry returned HTTP 409. Duplicate confirmation returned HTTP 200 and 409 with one movement and the winning actor. First stock creation produced one balance of 7.00 with two movements and the expected actors.
- Graphify rebuilt with 3,093 nodes, 7,538 edges and 174 communities.

## Live Electron walkthrough

Signed in through the native Electron app with disposable test accounts, a local renderer, and an isolated SQLite API. Verified Manager Product requests and peer approval, foreign-request isolation, fixed-Station Price creation and historical activation, own Production draft and submission, blocked self-confirmation, another recorder’s confirmation with a required variance note, and the resulting 48 units in Station Inventory and POS at the active ₱15.00 selling Price. Opened Manager User Management, Costing’s Production review list, and Production’s own history and new draft dialog. The backend suites cover the existing Costing and Production writes.

## Open policy decisions

Global Product master mutations and approved creation, Product self-approval, Production self-confirmation with a supervisory reason, draft takeover, and broader Manager submission notifications await decisions.

## Next phase

O.4D — Manager Accounting Operations. Daily Reading UI work remains scheduled for O.4E. BIR 10.30 remains on hold.
