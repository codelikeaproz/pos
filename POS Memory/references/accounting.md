# Accounting Context

Accounting Dashboard displays four cards. Outstanding Receivables sums positive net Credit balances after payments, including Credit MISC. Customers With Balance counts distinct Customers represented by those balances. Collections Today sums actual Credit Payments by Manila business date and displays the current month-to-date total beneath it. Unremitted Cash Sales includes all eligible Cash Product and MISC Orders at net value, across all dates.

## Current Station authority

- Accounting may use its Station's Accounting Dashboard financial metrics, Credit Monitoring and payments, O.R Transactions, MISC Orders, Sales Report and Excel export, Cashier Report, and Sale Remittance. Admin retains global authority. Manager uses shared Credit Monitoring and may record eligible repayments at the assigned Station. The Accounting Dashboard remains available to Accounting and Admin.
- Effective Station comes from the authenticated account. Client filters cannot expand it. Missing Station fails closed with 409. Direct foreign IDs and mixed foreign remittance selections are denied.
- Orders retain their original Station when a cashier transfers. Payment and remittance history inherit the recorded Order Station. Credit payments lock the Customer before the Order to serialize credit capacity with checkout. The Manager’s role, active status and assignment are rechecked under a shared User lock.
- Remittance validates every selected Order under lock. Fully voided Orders are excluded from the list and rejected in a submitted batch. Partial voids reduce the eligible remittance amount. A rejected batch writes no remittance metadata.
- Customer identity, activation, and credit limit are global master data. Accounting retains authorized global profile edits, including activation and credit-limit changes. These can affect every Station. The Customer registry count is global master-data context. Customer Management balances are Station-scoped for Accounting and Manager, and neither receives global availability there. Managers may also create Customers with the ₱500.00 default or an explicit limit and edit the shared limit.
- POS checkout still enforces global credit exposure. Restricting visibility does not change the credit capacity calculation.
- Exports use the same Station-scoped filtered query for metadata, totals, and worksheet rows.

Phase 10.26 retires Privilege/Privilege Assignment as active application concepts. Accounting authority remains role-based and does not gain Delivery receipt authority. At that phase Manager Credit Monitoring was read-only. O.4D enables assigned-Station Manager payment recording.

Accounting is a system role, not a business Privilege. It owns a separate credit/collection Dashboard and may use Customer Management, Credit Monitoring/payments, O.R Transactions, Sale Remittance, and Sales Report/export. It cannot use Admin configuration, inventory, Product, User, Station, Tax, or POS APIs. Admin retains all existing capability plus the shared Accounting modules.

Phase 10.24 removes active Tax Configuration. Phase 10.25 stores item-based MISC as Orders created only through POS F8 checkout. Accounting may list and review MISC Orders. Cash MISC is remittable and Credit MISC contributes to Customer debt and Credit payments. Reports follow their existing MISC classification. Accounting receives the assigned-Station Cashier Report.
