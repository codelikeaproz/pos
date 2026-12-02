# Phase 10.29C — Product Approval & Station Availability

## Status

Implemented in the working tree on 2026-12-02. Automated verification is recorded in `HandOff.md`. Phase 10.29C.1 completed the real MySQL schema rollout; only the manual Electron role walkthrough remains pending. Do not commit or push this phase without a separate request.

## Product master and approval

`items` remains global. `approval_status` is `PENDING` or `APPROVED` and is independent of `is_active`. The original Item creation migration defaults existing and legacy Products to `APPROVED`; legacy rows have no invented approver or approval timestamp. `created_by_id`, `requested_by_station_id`, `approved_by_id`, and `approved_at` preserve request and approval context. Request Station is not Product ownership.

Production creates Pending Products at its authenticated Station and can edit only its own Pending requests. Costing creates Approved Products, can edit global Product definitions, and can approve only requests from its own Station. Admin can create, edit, activate, and approve globally. Manager, Cashier, and Accounting cannot access Product Management. The API derives creator, request Station, and approval metadata from authenticated Users; submitted values are prohibited. Missing Production/Costing Station returns 409, and foreign Pending IDs are concealed from Costing with 404. Product deletion is unavailable; Admin deactivation preserves history.

Approval is an explicit `POST /api/items/{item}/approve` action. It changes only approval metadata. It does not create a Price, Station balance, Inventory Movement, or Production confirmation. Repeated approval returns 409.

## Availability

Price Item options and Price writes require an Approved, Active Product. POS listing and shortcuts also require Approved and Active, one active own-Station Price, and Station inventory assignment. Zero stock remains visible according to the existing POS presentation but cannot be added. Checkout locks and rechecks approval, active status, price, and quantity server-side. Historical Order snapshots remain unchanged. Item Delivery selection/submission also excludes Pending Products; Station Inventory records remain physical stock regardless of approval.

## Database and migration policy

Phase 10.29C.1 supersedes the initial rollout note. Because this remains a development database, approval metadata is defined directly in `create_items_table`; the temporary forward reconciliation migration was removed and MySQL was rebuilt from the consolidated migrations without inventing Station assignments. See [[../10.29C.1-mysql-schema-reconciliation/CONTEXT|Phase 10.29C.1 context]]. No package was added.

## Next

Phase 10.29D — Delivery-to-Production Domain Refactor. Daily Production, Costing confirmation, Daily Reading, and deep Accounting Station reconciliation remain deferred until separately requested.
