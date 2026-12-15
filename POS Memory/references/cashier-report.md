# Cashier Report

The report groups eligible Order Items from regular Cash, regular Credit / Utang, Cash MISC, and Credit MISC by the recorded Cashier, Station, and historical Product code, name, unit, and selling price. Phase 10.29O.2 supersedes the earlier MISC exclusion. Fully voided sales and item groups with no remaining quantity are omitted. Later Product, Price, and User changes cannot reprice or move historical sales.

Rows sum stored line subtotals and subtract recorded item void amounts. The screen, POS F11, and print show Subtotal, Senior Discounts, Sales Before Refunds, Refunds with count, and Total. The economic Refund adjusts the original Cashier’s total by its Manila posting date, including Refund-only periods. Handover confirmation adds no second adjustment. Detailed Refund rows and actors remain in authorized Refund History and Sales Report. Credit Payments, remittances, and inventory movements do not count as additional sales. Daily Reading retains its separate MISC category.

Admin retains explicit Station selection. Manager, Accounting, Costing, and the POS Cashier report path derive Station from the authenticated account. Missing Station returns 409. Production and guests have no access.

Admin, Manager, Accounting, and Costing use the Cashier selector on the full Report page. The default is All Cashiers. Options include active cashiers assigned to the authorized Station and cashiers with qualifying historical activity there in the selected period, including transferred and inactive accounts. Options carry only ID and name. A foreign or unrelated Cashier ID yields no groups. Date presets and custom boundaries use Manila time.

Cashier Report is read-only and remains separate from Daily Reading. Its Print Cashier Report action sends the current authorized Station, period, and displayed Cashier groups to the Windows print dialog. Selecting one cashier prints that cashier's items and totals. POS F11 uses the Station report view and hides the Print Cashier Report action for the Cashier role.

## Phase 10.29O.6

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].
