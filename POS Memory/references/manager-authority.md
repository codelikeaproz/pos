# Manager Authority

## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


Managers can perform the supported Cashier, Accounting, Production and Costing operations under their own account. Operational and financial records remain scoped to the assigned Station. Global Product and Customer master operations are explicitly authorized. Managers may directly create approved Products in Product Management, create approved Products directly in Production, approve eligible local requests including their own, and edit or change the active status of global Products. Station Price remains separate.

Managers can continue another employee’s local draft and confirm their own eligible submission. Continue Draft saves the takeover actor and timestamp on the first successful Manager edit or submission, and keeps the original recorder. Submission records the actual submitter. Draft edits use the draft revision and row lock. Confirmation keeps existing validation for approved active Products, compatible units, exactly one active positive Station Price, and notes for quantity variances. Only confirmed quantities post to stock.

Managers can set a shared Customer Credit Limit and use existing activation controls. Customer Management displays Station outstanding, while POS uses global credit capacity. Submission notices reach active local Costing users and Managers. Confirmation and variance notices reach the original recorder and active local Managers with recipient deduplication.

Admin-only system operations and protected accounts remain governed by the existing role boundary. Six roles, sixteen Manager modules and eight Manager Dashboard cards are retained. BIR Phase 10.30 remains on hold.


## Role architecture and purpose

Admin is the system administrator with authorized access across Stations and sole authority over Station administration and Admin and Manager appointments. Manager is the assigned-Station administrator under the O.4 target. Its purpose is to continue authorized Cashier, Accounting, Production, and Costing work during staffing absences. The Manager signs in and acts as Manager. The existing `users.role` and `users.station_id` represent this model.

The earlier read-only Product, Price, and Production proposal is superseded. The target takes effect module by module in O.4B–O.4E. This reference records both current access and the intended authority. [[references/manager-authority-matrix]]

| Capability | Current Manager access after O.4F | Target after implementation |
| --- | --- | --- |
| Dashboard and POS | Assigned-Station Dashboard and POS authority, including supported sales, voids and receipts | O.4E delivers eight Dashboard cards with Pending Production and Active Cashiers. |
| Staff | Own-Station User Management for Cashier, Accounting, Production and Costing, including role, profile, password and status actions | Implemented in O.4B |
| Product and Price | Approved creation and shared master editing and activation. Pending creation in Production and local approval including self-approval. Station Price history, creation and activation. | O.4G |
| Production | Local draft creation, editing, takeover and submission. Local history and eligible confirmation including self-confirmation. | O.4G |
| Stock and Spoilage | Assigned-Station inventory read and standard Spoilage workflow | Preserve allowed operations. Stock changes follow the supported inventory posting workflows |
| Customer and Credit | Shared Customer master operations and editable Credit Limit, Station outstanding and eligible Station Credit Payments. | O.4G. |
| O.R., MISC and remittance | Station history, POS MISC and eligible Cash remittance | Preserve current scopes and actions |
| Sales and Cashier Report | Own-Station reports, Sales Report Excel export, and Cashier Report printing | Completed in O.4E. |
| Daily Reading | Assigned-Station dates, Refresh, and Print | Implemented in O.4E. |

## Subordinate Users and protected accounts

The subordinate allowlist is explicitly defined in `UserRole::managerSubordinateRoles()` as Cashier, Accounting, Production, and Costing. Admin and Manager accounts are protected from Manager staff tools, including the acting Manager’s own role and Station. The own-profile and password flow remains available. User Management validates those roles and derives Station from the authenticated Manager. Role changes, password changes, and deactivation revoke tokens. User IDs and historical actor references are retained. See [[references/user-management]].

## Station isolation and attribution

`StationAccessService` derives the effective Station from the authenticated User for operational reads, searches, aggregation, pagination, details, mutations and downloads. Missing required Station uses HTTP 409, a foreign protected record is denied without disclosure, and unauthorized endpoints return HTTP 403. Request Station and actor IDs cannot replace recorded Station or authenticated actor. Staff mutations recheck the persisted target role and Station under the row lock.

- POS writes `orders.cashier_id` and inventory movement `actor_id` from the actual selling User. Cashier Report aggregates persisted actor IDs even if the actor is a Manager, has transferred, or later changes role. The Costing picker seeds options with active Station Cashiers plus actual historical actors. Sales Report and Daily Reading aggregate orders by recorded Station. O.R. and receivable details read recorded orders. Remittance uses `orders.remitted_by_id`. Credit Payment uses `credit_payments.recorded_by_id`.
- Production uses the compatibility fields `item_deliveries.delivered_by_id` for recorder and `received_by_id` for confirmer. Submission stores `submitted_at` and currently has no separate submitter field. Confirmation posts INVENTORY movement type `PRODUCTION` with the actual `actor_id`. Product requests preserve `created_by_id` and approval records `approved_by_id` where applicable.

## Product master, Price and Production

Items are shared master data. Managers can create approved Products in Product Management and directly in Production drafts. They may edit shared Products and change their activation status. Approval still verifies the pending request Station.

Submission freezes the report and notifies active Costing users and Managers at the Station. Confirmation checks the pending state, Product approval and unit, exactly one active positive Station Price, quantity limits and line variance notes. The original recorder and active local Managers receive the outcome once each.

## Accounting and shared Customer master

Managers can edit the shared Customer Credit Limit. Customer Management presents Station outstanding and POS uses global capacity.

## Reports and printing

The existing Electron IPC accepts validated report/receipt payloads. UI authority and the Laravel read endpoint are separate from IPC payload validation. POS receipt preview prints for authorized Admin, Manager and Cashier sales. The full Cashier Report shows print for Admin, Accounting, Manager and Costing using their authorized results. F11 print remains hidden for Cashier. Daily Reading data and printing are available to Admin, Accounting, Manager, and Costing. Accounting, Manager, and Costing use their assigned Station. Categories remain Cash / Product Sale, Customer Receivable, MISC, and Total. The stakeholder fixture is 188 transactions and ₱16,339.00. See [[references/printing]].

## Verification evidence

See [[references/manager-authority-verification]] for the approved capability review and current limitations.

## Roadmap

- **O.4A** Authority model, assessment, and security guards for existing access.
- **O.4B** Assigned-Station subordinate User Management with protected accounts and role/Station validation.
- **O.4C** Product, Price and Production actions after the applicable decisions.
- **O.4D** Station Credit Payments and Customer Management balance reconciliation.
- **O.4E** Sidebar, Dashboard, authorized downloads and printing.
- **O.4F** End-to-end authority and security verification.

Phase 10.30 BIR remains on hold. The security invariants are six stored roles, Admin-only global scope, server-derived operational Station, real actor attribution, and preserved historical and financial validation.

Product creation, editing and pending requests follow the uppercase Item Name standard. Approval metadata and Manager Station authorization are preserved. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6 Part C]].
