# Phase 10.26 — Operational Roles, Station-Scoped Management & Delivery Receiving

Status: **Implemented; automated verification complete. Manual Electron role walkthrough remains.**

## Authorization and roles

`users.role` is the sole authorization authority. Active roles are Admin, Manager, Cashier, Accounting, and Delivery. Privilege and Privilege Assignment UI, APIs, resources, relations, and tests are removed. Their legacy tables remain deprecated for historical compatibility and grant no access.

Admin is global. Manager and Cashier are Station-scoped. Accounting retains global accounting access. Delivery is a sender role limited to its own Delivery workflow and notifications. `StationAccessService` centralizes Station enforcement.

## Manager

- Lands on a Station-locked operational Dashboard and may use POS.
- May view own-Station inventory, create Spoilage, view Credit payment history, O.R/MISC, process remittance, and use Sales/Cashier reports. Phase 10.27 subsequently removed Monthly End from active Manager access.
- Credit Monitoring is read-only and Customer credit limits are not editable.
- User Management lists only own-Station Cashiers. Writes force `role=cashier` and the Manager's `station_id` regardless of client input.
- Product, Price, Station administration, Credit payments, and Monthly End reconciliation remain unavailable.

## Delivery receiving

States are `DRAFT → PENDING_RECEIPT → RECEIVED | RECEIVED_WITH_VARIANCE`. Drafts may be edited by their sender. Submission freezes target/items/sent quantities and has no inventory effect. Existing historical Deliveries migrate to `RECEIVED` with their prior quantity treated as sent and received, without reposting stock.

A target-Station Manager or Admin records every actual received quantity. Quantity may be zero or greater, has two-decimal precision, and may exceed sent. Variance is derived as `received - sent`: negative SHORT, zero MATCH, positive OVER. SHORT/OVER requires an item note. Only confirmation increases Station stock by actual received quantity and creates the DELIVERY movement. Status locking prevents double posting.

## Notifications

Submission notifies all active Managers at the target Station. Confirmation notifies the sender. Manager and Delivery users can list and mark read only their own notifications; actions deep-link to Delivery review.

## Delivery UI refinements — 2026-11-24

- Draft form order is Target Station, side-by-side Available/Selected Items, then Sender Note.
- Available Item checkboxes are full-width block rows. Item Code is hidden from the Draft selection presentation but remains stored in Delivery snapshots.
- The Selected Items pane receives additional width and compact Unit, Quantity Sent, and Remove columns so its action remains visible.
- Pending Receipt uses one table with regular-weight Item text and separate Sent Quantity, Quantity Received, and Receiver Note columns. Each note input stays inside its Item row; Overall Receiver Note remains separated below the table.

## Compatibility and schema

Final-active-Admin protection remains. Manager and Cashier require a Station; Accounting and Delivery clear stale Stations. MISC, Credit authority, Accounting, POS, and Product/Price administration remain unchanged. Phase 10.27 later made Monthly End snapshots and reconciliation stakeholder-deferred and inactive.

Because the project remains in clean-development migration mode, the existing Item Delivery create migrations directly define status, notes, timestamps, nullable receiver, and sent/received quantities. The temporary receiving alter migration was removed. `operational_notifications` retains a separate create migration because it is a new table.

## Deferred

Delivery cancellation/rejection, received-Delivery reversal, Delivery PDF/Excel export, notification email/SMS, and configurable RBAC.

## Verification

- Clean MySQL `migrate:fresh --seed` passed and created testable Admin, Manager, Cashier, Accounting, and Delivery accounts.
- The frontend login response validator now reads the shared five-role runtime list. This fixes valid Manager and Delivery logins being rejected after the API had already authenticated them; backend authorization and Station scope are unchanged.
- Full Laravel suite passed: **193 tests / 1,654 assertions**. Pint, TypeScript, and Electron production build passed. The latest Delivery modal refinements also passed TypeScript and Electron build. Graphify was refreshed.
- Login regression verification passed: **16 Auth API tests / 80 assertions**, frontend TypeScript, and the Electron production build.
- Manual Electron role and receiving checks remain pending.

Related: [[../../Rules]], [[../../Architecture]], [[../../Requirement]], [[../../PRD]], [[../../Database Schema]], [[../../HandOff]], [[../../references/inventory]], [[../../references/reporting]], [[../../references/accounting]], and [[../../references/deferred]].
