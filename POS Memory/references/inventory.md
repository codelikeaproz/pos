# Inventory Context

StationItem is the authoritative physical balance. Each positive confirmed Production line adds stock and writes one PRODUCTION movement in the same transaction. A zero line creates neither.

Confirmed positive quantities post physical inventory even when the Product lacks a Station selling price. POS requires a valid active Station Price in addition to its other availability checks.

## Read

- [[Architecture]] and [[Rules]]: current inventory architecture and invariants
- [[Database Schema]]: `station_items`, `inventory_movements`, deliveries, and spoilages
- [[phases/10.27-monthly-end-removal/CONTEXT|Phase 10.27 context]]: current removal and stakeholder-deferral decision
- [[phases/10.22B-monthly-inventory/Phase 10.22B Monthly Inventory Context|Phase 10.22B context]]: historical monthly count implementation
- Current inventory controllers, models, migrations, and feature tests under `backend/`

## Stable invariants

- Phase 10.29D supersedes active Delivery behavior with Production. Draft and submission have no stock effect. Atomic confirmation posts positive confirmed quantity and a `PRODUCTION` movement; zero posts neither stock nor movement. Historical `DELIVERY` movements remain included for ledger compatibility. See [[references/production]].

- Phase 10.26 Delivery submission has no stock effect. Only receipt confirmation adds actual `quantity_received` and one positive DELIVERY movement; repeat confirmation is rejected. See [[phases/10.26-operational-roles-delivery/CONTEXT]].
- Phase 10.28D confirms the Delivery role is sender-only and constrained to its own `delivered_by_id` records. Delivery may use narrow target-Station and active-Item lookup, but cannot receive, directly edit Station stock, or access Station Inventory management. See [[phases/10.28D-delivery-role-access/CONTEXT]].
- Phase 10.28E hardens `DRAFT → PENDING_RECEIPT → RECEIVED | RECEIVED_WITH_VARIANCE`. Only atomic receipt confirmation posts actual received quantities and matching positive DELIVERY movements; duplicate finalization is rejected. See [[references/delivery]] and [[phases/10.28E-delivery-send-receive/CONTEXT]].
- Phase 10.28F fixes the canonical formula as `received - sent`: SHORT below zero, MATCH at zero, OVER above zero. Stock and positive DELIVERY movement quantities equal positive physical receipt. Zero is valid SHORT history with no stock row or movement. See [[phases/10.28F-delivery-variance-inventory/CONTEXT]].

- `station_items.quantity` is authoritative Station stock. Product Management does not own stock quantity; Station Inventory monitors it.
- Phase 10.29C approval is separate from physical stock: a Pending Product may have Station Inventory history but remains unavailable for Price creation, POS listing, and checkout. Approval itself posts no stock or movement.
- Movement signs: SALE negative, DELIVERY positive, SPOILAGE negative, ADJUSTMENT signed.
- Stock status: quantity at or below 0 is Out of Stock; positive quantity at or below the Item's reorder point is Low Stock; above the threshold is Normal.
- Monthly End Inventory and Inventory Reconciliation are stakeholder-deferred and inactive. Their table-creation migration is removed, and no role has an active route, API, export, or Monthly End adjustment action.
- Do not replace the removed workflow unless a new stakeholder phase explicitly defines the count and adjustment rules.
- All active quantity inputs, storage, movement records, and report counts use at most two decimal places; a third fractional digit is rejected.
- Batch inventory writes accept at most 100 rows. The Item reorder point is internal with default `10.00`; Product Management does not expose it, while each Station assignment owns only its quantity.

Station Inventory shows the uppercase Item master name. Existing stock, Prices and historical snapshots are preserved. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6 Part C]].
