# Phase 10.28F — Delivery Variance & Inventory Posting Review

Status: Implemented; automated verification passed, manual Electron scenarios pending.

## Goal

Prove and harden the invariant that Delivery receipt increases target-Station inventory by the physical `quantity_received`, never by `quantity_sent` or by the variance.

## Existing implementation found

The existing receipt transaction already locked the Delivery, Delivery Items, and existing Station Item balances; derived variance server-side; required per-Item notes for discrepancies; skipped stock and movements for zero received; posted positive DELIVERY movements for actual received quantities; rolled back multi-Item failures; and rejected duplicate finalization. This phase retained that architecture.

## Variance formula

`variance = quantity_received - quantity_sent`

- SHORT: variance is less than zero.
- MATCH: variance equals zero.
- OVER: variance is greater than zero.

Calculations and comparisons now use integer hundredths rather than floating point in both receipt processing and API resource presentation.

## Zero receipt rule

Zero is an explicit valid receipt, not an empty value. When sent quantity is positive, zero is SHORT, requires an Item-level receiver note, produces Received with Variance, and creates neither a Station Item row nor a zero-value Inventory Movement when no balance exists. Delivery history remains the physical receipt record.

## Note rules

MATCH notes are optional. SHORT, OVER, and zero/SHORT require trimmed, meaningful Item-level receiver notes. The overall receiver note remains optional and does not replace discrepancy notes. Backend validation remains authoritative.

## Inventory posting

`station_items.quantity` remains authoritative. Receipt uses the frozen `item_deliveries.station_id` and each frozen Delivery Item reference. Existing balances increase by actual received quantity. A missing positive balance is safely created under the Station lock and the existing unique `(station_id, item_id)` constraint. The receiver payload cannot redirect the Station or substitute the Item.

## Station Item locking

Receipt now locks the target Station before locking/querying Station Items, matching the established first-assignment serialization pattern. Existing balance rows remain locked before read-modify-write, preventing stale overwrites with other inventory transactions that follow the same locking order.

True simultaneous MySQL requests were not exercised by the SQLite test runner. Lock ordering and duplicate-finalization behavior were inspected and regression tested sequentially; production concurrency remains protected by database transactions, row locks, and the unique Station-Item constraint.

## Movement rules

Each positive received Item creates exactly one positive DELIVERY movement whose quantity equals `quantity_received`, referenced to its `item_delivery_item`. Zero creates no movement. Delivery variance never creates an ADJUSTMENT movement and is never posted as sent quantity plus a correction.

## Atomicity and duplicate protection

Delivery metadata, line receipts, stock, movements, final status, receiver identity/time, and completion notification commit in one transaction. A forced later movement failure rolls every earlier Item back. The locked Pending Receipt status check permits only one finalization; retries cannot change stock, movements, or metadata.

## UI reconciliation

Pending Receipt now displays a live decimal-safe preview beside every quantity: SHORT, MATCH, or OVER with signed variance. Empty/invalid input remains distinct from zero. Variance notes are visibly marked required through the input label and placeholder. The frontend sends only received quantity and notes; the backend derives classification, variance, and final status. Finalized detail remains read-only and displays Sent, Received, Variance, Result, and Receiver Note from the server response.

## Historical integrity

Delivery Items retain Item code, name, and unit snapshots, while the Delivery retains original Station, sender, receiver, and timestamps. Later master-data changes or User deactivation do not rewrite finalized Delivery interpretation.

## Database decision

No migration or new table was required. Existing decimal fields, references, snapshots, Station Item uniqueness, and Inventory Movement references fully support the reviewed invariants.

## Test results

- Focused variance, Delivery workflow/access, Manager Station, Station Inventory, checkout, and Spoilage regression: 62 tests, 638 assertions passed.
- Full Laravel suite: 214 tests, 1,826 assertions passed.
- Pint: passed.
- Frontend TypeScript and Electron production build: passed.
- Migration status: all migrations ran; no schema change required.
- `git diff --check`: passed.
- Graphify refreshed: 2,546 nodes and 6,279 edges.

## Manual verification

Pending: Electron MATCH 10/10, SHORT 10/7, OVER 10/12, ZERO 10/0 scenarios and inspection of Delivery history, Station Inventory, movement history, and finalized detail.

## Known gaps

No true parallel-request concurrency test was performed in the current SQLite test environment. Delivery cancellation, rejection, reversal, reconciliation, notification redesign, and export remain outside this phase.

## Next phase

Phase 10.28G — Delivery Notifications & History.
