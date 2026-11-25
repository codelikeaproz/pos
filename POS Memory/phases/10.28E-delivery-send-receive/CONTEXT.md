# Phase 10.28E — Delivery Send & Receiving Workflow

Status: Implemented; automated verification passed, manual Electron workflow testing pending.

## Goal

Harden the existing Item Delivery lifecycle from sender Draft through target-Station receipt without redesigning variance handling, inventory posting, notifications, or role boundaries.

## Existing implementation found

The repository already stored sender-owned Drafts, sent and received quantities, sender/receiver notes, submission and receipt timestamps, receiver identity, persistent notifications, and the final receipt status. Phase 10.28E keeps that model and closes validation, concurrency, state-label, and user-confirmation gaps.

## Canonical state machine

`DRAFT → PENDING_RECEIPT → RECEIVED | RECEIVED_WITH_VARIANCE`

- Draft is editable by its owning Delivery sender or Admin under the established access rules.
- Pending Receipt freezes the target Station, Item lines, and quantities sent.
- Received means every received quantity exactly matches its sent quantity.
- Received with Variance means at least one received quantity differs, including an explicit zero receipt.
- Finalized records are immutable. Duplicate submit or receipt attempts return a conflict and never repeat notifications, stock changes, or movements.
- Cancellation, rejection, backward transitions, and received-Delivery reversal are not active states or actions.

## Draft workflow

Draft creation and editing remain stock-neutral. The server controls the initial status and Delivery number, derives the sender from authentication, rejects duplicate Item lines and invalid/nonpositive quantities, and does not create Station balances or Inventory movements.

## Submission and freeze

Submission locks and reloads the Delivery, verifies it is still Draft, locks the target Station and all Delivery lines, and revalidates that the Draft is nonempty, all sent quantities remain positive, and every referenced Item still exists and is active. Only then does it change the status to Pending Receipt, record the submission time, and notify eligible target-Station Managers. The frontend presents an explicit confirmation that submission freezes the Station, Items, and quantities.

## Receiving and finalization

Only Admin or a Manager assigned to the target Station may confirm receipt. Every line requires an explicit received quantity; missing, negative, excessive-precision, and otherwise invalid values are rejected. Zero is valid and records a variance. Existing receiver-note requirements for SHORT/OVER results remain authoritative.

Receipt confirmation stores actual received quantities and notes, derives the final status, records receiver identity and receipt time, increases the target Station balance by actual received quantity, writes matching positive DELIVERY movements, and notifies the sender.

## Concurrency and transaction safety

Submission and receipt operate in database transactions with row locks. Receipt status, line results, Station balances, Inventory movements, and the completion notification commit as one unit. A simulated movement-write failure confirms the transaction rolls back the Delivery, lines, balances, and movements; a retry succeeds once. A later duplicate receipt is rejected without posting stock twice.

## UI reconciliation

The Item Delivery page uses consistent title-case labels: Draft, Pending Receipt, Received, and Received with Variance. Draft send and Pending receipt actions use confirmation dialogs with loading protection. If an API mutation fails, the page attempts to reload the authoritative Delivery detail. State-based actions remain: sender edit/submit in Draft, receiver confirmation in Pending Receipt, and view-only finalized history.

## Inventory effect

Draft creation, Draft editing, and submission have zero inventory effect. Only successful receipt confirmation increases `station_items.quantity`, using actual `quantity_received`, and writes one positive DELIVERY movement per received line inside the same transaction.

## Role regression

Phase 10.28D remains authoritative: Delivery is sender-only and sees its own records, Managers receive only for their assigned target Station, and Admin is global. Cashier, Accounting, Delivery senders, and foreign-Station Managers cannot confirm receipt.

## Database decision

No migration or new table was needed. Existing `item_deliveries`, `item_delivery_items`, `station_items`, `inventory_movements`, and `operational_notifications` fields and constraints fully support the hardened workflow.

## Verification

- Focused Delivery, Manager, receipt, and Spoilage regression: 45 tests, 408 assertions passed.
- Full Laravel suite: 211 tests, 1,777 assertions passed.
- Pint: passed.
- Frontend TypeScript: passed.
- Electron production build: passed.
- Migration status: all migrations ran.
- Graphify: refreshed after implementation and documentation updates.
- `git diff --check`: passed.

## Manual verification

Pending: Electron walkthrough for Draft create/edit, send confirmation, frozen Pending state, target-Station Manager receipt, exact/short/over/zero quantities, finalized read-only display, and duplicate-action prevention.

## Known gaps and next phase

Phase 10.28E does not add cancellation, rejection, reversal, Delivery export, or a new notification design. Detailed variance and inventory-posting review remains Phase 10.28F; notification and history review remains Phase 10.28G.

Next: Phase 10.28F — Delivery Variance & Inventory Posting Review.
