# Phase 10.29D — Delivery-to-Production Domain Refactor

## STATUS

Implemented in the working tree on 2026-12-03. Not committed or pushed. Manual Electron walkthrough pending.

## GOAL

Replace the active Delivery interpretation with Production terminology and authority while preserving the hardened transactional behavior and historical data.

## BUSINESS CORRECTION

Production records what its Station produced. Costing verifies the reported quantity before it becomes Station inventory. Manager is not the confirmer.

## OLD DOMAIN

Item Delivery used sender/receiver, sent/received quantities, Pending Receipt, and Received states. Production had transitional access to that workflow after the Delivery role was retired.

## NEW DOMAIN

Production uses recorder/confirmed-by actors, reported/confirmed quantities, Pending Confirmation, and Confirmed states. Routes are `/api/productions` and `/productions`.

## TERMINOLOGY MAP

| Historical active term | Current term |
|---|---|
| Item Delivery | Production |
| Sender | Recorded By |
| Target Station | Production Station |
| quantity sent | quantity reported / Quantity Produced |
| quantity received | quantity confirmed |
| Pending Receipt | Pending Confirmation |
| Received | Confirmed |
| Received with Variance | Confirmed with Variance |
| Receiver Note | Confirmation Note |

## DATABASE STRATEGY / TABLE-COLUMN DECISION

Option B was selected: retain legacy physical tables and columns behind `Production` and `ProductionItem`. This is the safest compatibility boundary because notification and inventory references are polymorphic strings without foreign keys, while User/Station/Item relationships are restrictive. No migration or data copy is required.

## STATUS, QUANTITY, AND ACTOR MIGRATION

New writes store canonical Production statuses. Read-time mapping translates legacy Pending Receipt/Received states. API resources expose reported/confirmed quantities and recorder/confirmer actors while physical values remain in the legacy columns without precision loss.

## PRODUCTION OWNERSHIP / AUTHORIZATION TRANSITION

Production is server-bound to its User Station and sees its own records. Costing sees and confirms non-Draft own-Station records. Admin is global. Manager, Cashier, and Accounting are denied. Production cannot self-confirm.

## INVENTORY SAFETY / VARIANCE PRESERVATION

Transactions, row locks, duplicate guards, rollback, immutable snapshots, and exact hundredths are retained. Draft/submission have no stock effect. Confirmation posts only positive confirmed quantity through `PRODUCTION`; zero is valid with no movement. Historical `DELIVERY` rows remain unchanged.

## HISTORICAL DATA

IDs, Station, Product snapshots, quantities, timestamps, actors, notes, old statuses, and `DEL-*` identifiers stay in place. New records use `PRD-*`. Historical 10.28 phase docs are not rewritten.

## UI / API TERMINOLOGY

Active navigation, page, dialogs, notifications, routes, services, types, resources, statuses, and quantity labels use Production terms. Manager's obsolete receiving surface is removed.

## TEST RESULTS

- Focused Production API: 10 tests / 91 assertions passed.
- Full Laravel Feature suite: 223 tests / 1,736 assertions passed.
- PHP 8.3 Pint, frontend TypeScript, Electron production build, MySQL migration status, schema/data audit, and `git diff --check` passed.
- Live MySQL has the two compatibility tables, zero Delivery-role Users, no missing Production/Costing Stations, and currently no Production/history or movement rows.

## MANUAL VERIFICATION

Pending. No live Electron walkthrough was performed during implementation.

## KNOWN GAPS

Final Production Entry polish (10.29E), Costing confirmation/pricing enhancements (10.29F), final inventory/POS availability design (10.29G), and notification enhancements (10.29H) remain deferred. Daily Reading is not implemented.

## NEXT PHASE

Phase 10.29E — Production Entry.
