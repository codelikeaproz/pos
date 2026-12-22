# Production Workflow Reference

## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


Phase 10.29O.4C adds assigned-Station Manager Product, Price, and Production operations. See [[phases/10.29O.4C-manager-production-costing/CONTEXT|Phase 10.29O.4C]].

Phase 10.29H completes [[references/notifications|Production notifications]] and adds signed variance with the snapshot unit to finalized detail.

Phase 10.29G verifies atomic posting, duplicate confirmation, first inventory creation, and checkout overlap on MariaDB. The submitted and confirmed snapshots retain their original meanings.

Phase 10.29F adds Costing review and explicit quantity verification. A mismatch between the reported unit and current Product unit blocks confirmation until resolved. Product approval and Price changes remain independently saved. Confirmation requires exactly one positive active selling Price for every line at the Production Station. Saving a valid Price refreshes readiness in the review dialog.

Production users can create Products that are immediately eligible for drafts. Costing confirms the quantities after submission. The active Product requirement and the approval gate for legacy Pending Products still apply before stock is posted.

Production can correct active Products it created for its assigned Station, including automatically approved Products and its legacy Pending requests. Manual approval ends Production editing. Costing manages the assigned Station's Shortcut Code and sees it before Item Code in Product Management. Existing Production snapshots retain their recorded values.

The Manager Product Management table shows approval state for pending requests. Admin and Costing retain the Approve action for eligible Pending Products.

Production supersedes the former active Item Delivery interpretation after stakeholder clarification. Historical Phase 10.28 Delivery documents remain accurate records of what existed; this file is current authority.

## Roles and Station authority

- Production records Production for `authenticated_user.station_id`; it cannot choose or manipulate another Station.
- Production owns Drafts it recorded and cannot edit another recorder's Draft.
- Costing confirms only Production for its authenticated Station.
- Admin may view, record, and confirm globally.
- Manager can create, edit, continue and submit drafts at the assigned Station. Draft takeover preserves the original recorder and records the actual takeover and submission actors. Manager can confirm eligible local submissions including their own.
- Cashier and Accounting have no Production workflow access. Production cannot confirm its own record.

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

Application models, routes, resources, payloads, and UI use Production terminology. Physical `item_deliveries`/`item_delivery_items` and their legacy columns remain temporarily to preserve IDs, restrictive foreign keys, snapshots, actors, timestamps, notifications, and historical identifiers. New records use `PRDYYYYMMDD######` with the Manila date and the ID padded to at least six digits. Previously issued dashed `PRD` and legacy `DEL` identifiers retain their stored values. Old stored status values are translated at read time.

## Deferred

- Phase 10.29E: final Production Entry enhancements.
- Phase 10.29F: Costing confirmation and pricing enhancements.
- Phase 10.29G: final Production inventory posting/POS availability design.
- Daily Reading remains out of scope.

### Removing an unfinished draft

A draft needs at least one product to save. Clearing the selection leaves a saved draft unchanged. Remove Draft explicitly discards an authorized draft after confirmation. The API checks the current revision, actor, Station and draft status under a lock before removing the draft and its lines.

Inline Product creation and Product review uppercase Item Codes and Item Names. Managers can create active Products directly in their assigned Station’s Production draft. The new Product is immediately eligible for the draft. Existing pending requests still use the approval workflow. Stored Production line codes and names retain their recorded values. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6 Part C]].
