# Cashier Report

The report groups eligible Order Items from regular Cash, regular Credit / Utang, Cash MISC, and Credit MISC by the recorded Cashier, Station, and historical Product code, name, unit, and selling price. Phase 10.29O.2 supersedes the earlier MISC exclusion. Fully voided sales and item groups with no remaining quantity are omitted. Later Product, Price, and User changes cannot reprice or move historical sales.

Rows sum stored line subtotals and subtract recorded item void amounts. Subtotal adds the displayed row amounts in centavos. Senior Discounts sums the stored eligible Order-level discounts once per Order, including regular and MISC Cash and Credit sales. The cashier Total retains the net Order calculation after discounts and voids. The report displays all three fields, including a zero discount. Historical inconsistencies do not alter these source amounts. Credit Payments, remittances, and inventory movements do not count as additional sales. Daily Reading retains its own separate MISC category and uses net transaction values.

Admin retains explicit Station selection. Manager, Accounting, Costing, and the POS Cashier report path derive Station from the authenticated account. Missing Station returns 409. Production and guests have no access.

Costing uses the shared Report page with the Station shown as text. Its Cashier selector offers active assigned Cashiers and Cashiers with eligible regular or MISC sales in the Station and selected period, including transferred and inactive accounts. Options carry only ID and name. A foreign or unrelated Cashier ID yields no groups. Date presets and custom boundaries use Manila time.

Cashier Report is read-only and remains separate from Daily Reading. Its Print Cashier Report action sends the current authorized Station, period, and displayed Cashier groups to the Windows print dialog. Costing retains its existing role scope. POS F11 uses the same report view and hides the Print Cashier Report action for the Cashier role.

## Phase 10.29O.6

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].
