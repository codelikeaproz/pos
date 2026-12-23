# Accounting Context

[[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|Phase 10.29O.6G.4.1]] replaces the standalone historical credit section with six standard cards and a contextual pending Refund alert. Historical financial fields remain authoritative in the scoped report APIs and details.

[[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]] shows gross historical Credit Payments as Collections and reconciles actual historical Credit payouts separately when present. Sale Remittance shows Cash Sales After Voids, applicable confirmed Cash Refunds, and Total Remittable Amount.

Accounting Dashboard displays six cards: Outstanding Receivables, Collections Today, Monthly Collections, Cash Ready for Remittance, Customers With Balance, and Cash Refunds This Month. Cash Ready for Remittance includes eligible Cash Product and Cash MISC Orders across all dates at their remaining remittable value. Cash Refunds This Month follows confirmed cash handovers in the Manila month. The conditional pending notice shows the customer obligation and the value excluded from remittance separately. Pending payouts outside current remittance have a separate amount. Sale Remittance displays applicable confirmed Refund deductions for selected eligible Orders.

Sale Remittance lists the confirmed payout for the original Order in the Refund column. The Cash Amount column shows the existing remaining, held, or historical remitted amount. Pending Refund is derived from the existing remittance hold and excludes the Order from individual and Select All selection. The confirmation compares Cash Sales After Voids and confirmed deductions against the authoritative remittable total. The red Remit button sits below the selected-Order totals and spans the width of the summary.

## Current Station authority

- Accounting may use its Station's Accounting Dashboard financial metrics, Credit Monitoring and payments, O.R Transactions, MISC Orders, Sales Report and Excel export, Cashier Report, Daily Reading, and Sale Remittance. Reading can be opened and printed for the assigned Station. Admin retains global authority. Manager uses shared Credit Monitoring and may record eligible repayments at the assigned Station. The Accounting Dashboard remains available to Accounting and Admin.
- Effective Station comes from the authenticated account. Client filters cannot expand it. Missing Station fails closed with 409. Direct foreign IDs and mixed foreign remittance selections are denied.
- Orders retain their original Station when a cashier transfers. Payment and remittance history inherit the recorded Order Station. Credit payments lock the Customer before the Order to serialize credit capacity with checkout. The Manager’s role, active status and assignment are rechecked under a shared User lock.
- Remittance validates every selected Order under lock. Fully voided Orders are excluded from the list and rejected in a submitted batch. Partial voids reduce the eligible remittance amount. A rejected batch writes no remittance metadata.
- Customer identity, activation, and credit limit are global master data. Accounting retains authorized global profile edits, including activation and credit-limit changes. These can affect every Station. The Customer registry count is global master-data context. Customer Management balances are Station-scoped for Accounting and Manager, and neither receives global availability there. Managers may also create Customers with the ₱500.00 default or an explicit limit and edit the shared limit.
- POS checkout still enforces global credit exposure. Restricting visibility does not change the credit capacity calculation.
- Exports use the same Station-scoped filtered query for metadata, totals, and worksheet rows.

Phase 10.26 retires Privilege/Privilege Assignment as active application concepts. Accounting authority remains role-based and does not gain Delivery receipt authority. At that phase Manager Credit Monitoring was read-only. O.4D enables assigned-Station Manager payment recording.

Accounting is a system role, not a business Privilege. It owns a separate credit/collection Dashboard and may use Customer Management, Credit Monitoring/payments, O.R Transactions, Sale Remittance, and Sales Report/export. It cannot use Admin configuration, inventory, Product, User, Station, Tax, or POS APIs. Admin retains all existing capability plus the shared Accounting modules.

Phase 10.24 removes active Tax Configuration. Phase 10.25 stores item-based MISC as Orders created only through POS F8 checkout. Accounting may list and review MISC Orders. Cash MISC is remittable and Credit MISC contributes to Customer debt and Credit payments. Reports follow their existing MISC classification. Accounting receives the assigned-Station Cashier Report.
