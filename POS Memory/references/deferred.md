# Deferred Work Register

Phase 10.29G implemented Production inventory posting and POS availability safeguards. Phase 10.29H owns Production Notifications & History. Daily Reading remains deferred.

Read this before implementing a future-facing feature. A current user request must explicitly activate deferred work.

## After Phase 10.29A

- Phase 10.29D Delivery-to-Production refactor is implemented. Phase 10.29E owns final Production Entry enhancements; 10.29F owns Costing confirmation/pricing enhancements; 10.29G owns final Production inventory/POS availability; 10.29H owns notification enhancements.
- Phase 10.29C.1 consolidated Product approval into the Item creation migration, rebuilt development MySQL, and completed the Station-assignment audit. No schema or assignment blocker remains.
- Later Costing phases: Daily Reading and Cashier Report under authenticated Station scope. Station-specific approved selling-price authority is complete in Phase 10.29B.
- Phase 10.29K: deep Accounting Station-scope reconciliation across financial controllers and queries.
- Legacy Delivery table/column names remain an intentional physical compatibility layer. Do not mechanically rename them without a separately approved expand/migrate/contract plan.

Current authority and status are maintained in [[Rules]], [[Requirement]], [[PRD]], and [[HandOff]].

- Phase 10.28B owns the focused Manager User Management review; Phase 10.28C owns complete Manager module/sidebar and Station-display reconciliation. Phase 10.28A intentionally established only the fixed role and server-authoritative Station boundary.
- Phase 10.28D finalized Delivery role access and sender ownership. Phase 10.28E finalized the active send/receive state transitions and exactly-once transaction boundary. Variance/inventory-posting review remains 10.28F, and notification/history review remains 10.28G.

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

### Monthly End Inventory

- **Status:** STAKEHOLDER-DEFERRED.
- **Reason:** Previously implemented internally but not yet presented to or approved by stakeholders.
- **Current state:** Removed from the active application; historical migration/tables remain legacy and inert.
- **Rule:** Do not restore or continue development until stakeholder requirements are confirmed. Revalidate the workflow instead of assuming the historical implementation is final.

### Inventory Reconciliation

- **Status:** STAKEHOLDER-DEFERRED.
- **Reason:** Designed around Monthly End Inventory and therefore inactive while Monthly End is deferred.
- **Current state:** Removed from the active application; historical reconciliation metadata and movements are preserved.
- **Rule:** Do not restore until stakeholders confirm the physical counting and variance workflow.

### Other inventory decisions

- Generic/manual inventory adjustment workflow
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
- Notification email/SMS and a shared navbar unread bell are deferred; persistent in-app Manager/Delivery notification history is active.
- Broader audit logging and configurable operational KPI thresholds remain deferred. Account deactivation/reactivation is implemented and replaces User deletion.
## Customer extensions

- Legacy Customer payroll/app/funding/employment codes, sequence, and co-maker
