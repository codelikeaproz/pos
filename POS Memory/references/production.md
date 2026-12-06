# Production Workflow Reference

Phase 10.29H completes [[references/notifications|Production notifications]] and adds signed variance with the snapshot unit to finalized detail.

Phase 10.29G verifies atomic posting, duplicate confirmation, first inventory creation, and checkout overlap on MariaDB. The submitted and confirmed snapshots retain their original meanings.

Phase 10.29F adds Costing review and explicit quantity verification. A mismatch between the reported unit and current Product unit blocks confirmation until resolved. Product approval and Price changes remain independently saved. Confirmation requires exactly one positive active selling Price for every line at the Production Station. Saving a valid Price refreshes readiness in the review dialog.

Production users can create Products that are immediately eligible for drafts. Costing confirms the quantities after submission. The active Product requirement and the approval gate for legacy Pending Products still apply before stock is posted.

Production can correct active Products it created for its assigned Station, including automatically approved Products and its legacy Pending requests. Manual approval ends Production editing. Costing manages the assigned Station's Shortcut Code and sees it before Item Code in Product Management. Existing Production snapshots retain their recorded values.

The Product Management table omits the Approval column. Admin and Costing retain the Approve action for eligible legacy Pending Products.

Production supersedes the former active Item Delivery interpretation after stakeholder clarification. Historical Phase 10.28 Delivery documents remain accurate records of what existed; this file is current authority.

## Roles and Station authority

- Production records Production for `authenticated_user.station_id`; it cannot choose or manipulate another Station.
- Production owns Drafts it recorded and cannot edit another recorder's Draft.
- Costing confirms only Production for its authenticated Station.
- Admin may view, record, and confirm globally.
- Manager, Cashier, and Accounting have no Production workflow access. Production cannot confirm its own record.

## State machine

`DRAFT → PENDING_CONFIRMATION → CONFIRMED | CONFIRMED_WITH_VARIANCE`

Draft is editable by its authorized recorder. Submission freezes Station, Product snapshots, and reported quantities. Final states are immutable. Duplicate submission and confirmation are rejected under row locks.

The shared Production table uses existing POS and Price status colors for Costing and Production. Pending Confirmation uses the same red as Inactive Price and Out of Stock, Confirmed uses the same green as Active Price, and Confirmed with Variance uses the same yellow as Low Stock. Draft is neutral. Status labels remain visible.

## Quantities and variance

- `quantity_reported`: amount Production reports as produced.
- `quantity_confirmed`: amount Costing/Admin verifies.
- Variance: `quantity_confirmed - quantity_reported`, calculated in exact integer hundredths.
- Negative is SHORT, zero MATCH, positive OVER.
- SHORT/OVER require a meaningful line Confirmation Note. Zero confirmed is valid SHORT.

## Inventory

Draft and submission do not affect inventory. Confirmation atomically increases the frozen Station's authoritative `station_items.quantity` by positive confirmed quantity and records one `PRODUCTION` movement. Zero confirmed creates no balance or movement. Historical `DELIVERY` movements remain immutable ledger history.

## Product approval and pricing

Production lines require Approved + Active Products. Referencing a Product never approves it. Production cannot set selling Price; Phase 10.29B Station-specific Price remains independent.

## Compatibility storage

Application models, routes, resources, payloads, and UI use Production terminology. Physical `item_deliveries`/`item_delivery_items` and their legacy columns remain temporarily to preserve IDs, restrictive foreign keys, snapshots, actors, timestamps, notifications, and historical identifiers. New records use `PRD-YYYYMMDD-######`; historical `DEL-*` values are not rewritten. Old stored status values are translated at read time.

## Deferred

- Phase 10.29E: final Production Entry enhancements.
- Phase 10.29F: Costing confirmation and pricing enhancements.
- Phase 10.29G: final Production inventory posting/POS availability design.
- Daily Reading remains out of scope.
