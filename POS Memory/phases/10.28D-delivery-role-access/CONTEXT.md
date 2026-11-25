# Phase 10.28D — Delivery Role & Access Boundary

Status: Implemented; automated verification passed, manual Electron role walkthrough pending.

## Goal

Confirm and harden Delivery as the fixed sender-side operational role without redesigning the existing Item Delivery state machine, receiving variance, inventory posting, or notification workflow.

## Existing implementation found

The repository already had the required architecture. Delivery authenticates through the normal `users` and Sanctum path, lands on Item Delivery, can create/edit/submit sender-owned Drafts, and sees only its own Delivery history. Manager list/detail/receipt access is target-Station scoped. Admin remains global. Draft and submission have no stock effect; only Admin or the target-Station Manager can confirm receipt and post inventory. Operational notifications are recipient-owned.

## Delivery role definition and Station decision

Delivery is `users.role = delivery`, not a separate account type or permission assignment. A Delivery User does not require `users.station_id`; the User is a sender and selects a target Station on each Delivery record. `item_deliveries.station_id` is the destination and must not be confused with User assignment.

## Final access matrix

| Module | Delivery access | Scope / operation |
|---|---|---|
| Item Delivery | Yes | Sender-side only |
| Drafts | Yes | Own create, view, and edit |
| Submitted history/details | Yes | Own records, read-only after submission |
| Target Station lookup | Yes | Operational read for Draft creation |
| Active Item lookup | Yes | Operational read for Draft creation |
| Notifications | Yes | Own recipient records only |
| My Profile | Yes | Existing authenticated profile behavior |
| Receipt confirmation | No | Admin or target-Station Manager only |
| POS, Product/Price/Station management, Station Inventory, Spoilage | No | Backend role denial |
| Credit, O.R, MISC, Remittance, Sales/Cashier reports, Customers, Accounting | No | Backend role denial |
| User/Cashier Management | No | Backend role denial |
| Monthly End, Reconciliation, Privileges, Audit Logs | No | Retired/deferred or not implemented |

## Sender ownership and direct-ID protection

`item_deliveries.delivered_by_id` is set from the authenticated sender. Delivery list/search/pagination first applies that sender ID, so foreign records and totals are not exposed. Show, update, and submit return 404 for another sender's Draft or submitted Delivery. Submission does not restore edit permission.

## Operational lookups

`GET /api/item-delivery-options` is limited to Admin/Delivery and returns valid Stations plus active Item identity/unit fields required by the Draft form. It does not expose Product, Price, Station, or Station Inventory mutation authority.

## Separation of duties and inventory safety

- Sender: Delivery or Admin under the existing workflow.
- Receiver: Admin or Manager whose authenticated Station matches the Delivery target.
- Delivery cannot call receipt confirmation or directly mutate Station stock.
- Draft creation, Draft editing, and submission create no StationItem or InventoryMovement.
- Confirmed receipt remains the only Delivery path that posts actual received quantity and a positive DELIVERY movement.

## Security and UI reconciliation

Focused tests now cover Delivery authentication without Station assignment, inactive login denial, narrow operational lookups, foreign Draft/submitted IDOR attempts, sender-scoped search/pagination, receiving denial, inventory non-posting, and denial from unrelated modules. The Delivery sidebar groups Item Delivery and Notifications under Operations. Item Delivery uses sender-only wording and does not present receipt controls to Delivery.

## Verification

- Focused Delivery/Manager authorization: 29 tests, 213 assertions passed.
- Full Laravel suite: 204 tests, 1,694 assertions passed.
- Pint: passed.
- Frontend TypeScript and Electron production build: passed.
- Migration status: all migrations ran; no schema change required.
- `git diff --check`: passed.

## Manual verification

Pending: Electron login walkthrough for Delivery, direct frontend URL redirects, own Draft/submitted interactions, Manager target-Station receiving, Admin global regression, and My Profile presentation.

## Known gaps and next phase

Detailed state transitions belong to Phase 10.28E. Variance and inventory-posting review belongs to 10.28F. Notification/history behavior belongs to 10.28G. Cancellation/rejection, reversal, export, Audit Logs, generic RBAC, Privileges, and Monthly End remain outside this phase.

Next: Phase 10.28E — Delivery Send & Receiving Workflow.
