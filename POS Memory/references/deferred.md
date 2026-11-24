# Deferred Work Register

Read this before implementing a future-facing feature. A current user request must explicitly activate deferred work.

Current authority and status are maintained in [[Rules]], [[Requirement]], [[PRD]], and [[HandOff]].

## Tax

- VAT Registered operation, charging/extraction, product tax classifications, and VAT/BIR reporting are not active product scope. Reintroduction requires a new confirmed stakeholder requirement.

## Accounting

- Credit payment void/reversal and collection-specific receipt policy
- Accounting audit logging beyond the existing immutable payment history
- MISC Order void/reversal and refund handling

## POS transaction controls

- Cash refund payout/disbursement after a sale void
- Void reversal/unvoid
- Partial void discount reallocation for Senior-discounted Orders
- Credit-payment reversal remains required before a paid Credit Order can ever be voided

## Inventory

- Generic/manual inventory adjustment workflow
- Reconciliation reversal or unreconcile workflow
- Automatic low-stock notifications and replenishment remain deferred; the Item-level reorder threshold and visual Low Stock status are active.
- A dedicated Stock Threshold configuration UI for editing `items.reorder_point` remains deferred. Product Management must not expose the threshold.
- Delivery cancellation/rejection, received-Delivery reversal, and Delivery Excel/PDF export remain deferred. Confirmed Delivery stock is immutable in Phase 10.26.

## Reporting

- Cashier Report Excel/PDF/CSV export and formal printing
- PDF and CSV export
- Formal report printing
- Advanced charts and comparative analytics

## Hardware

- Cash Drawer controller execution after its interface and command are confirmed
- Remaining physical printer and drawer validation

## Other

- Removed Consignee and Consignment Account workflows require new stakeholder analysis before reintroduction.
- Privilege and Privilege Assignment are retired and their legacy tables are inert. Any future configurable RBAC redesign requires stakeholder consultation; `users.role` is the current authority.
- Notification email/SMS and a shared navbar unread bell are deferred; persistent in-app Manager/Delivery notification history is active.
- Broader audit logging and configurable operational KPI thresholds remain deferred. Account deactivation/reactivation is implemented and replaces User deletion.
## Customer extensions

- Legacy Customer payroll/app/funding/employment codes, sequence, and co-maker
