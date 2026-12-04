# Cashier Report

The report groups recorded regular SALE lines by Cashier and historical Product code, name, unit, and selling price. MISC is excluded. Item void reductions and the existing final Product total calculation remain authoritative. Later Product, Price, and User changes cannot reprice or move historical sales.

Admin retains explicit Station selection. Manager, Accounting, Costing, and the POS Cashier report path derive Station from the authenticated account. Missing Station returns 409. Production and guests have no access.

Costing uses the shared Report page with the Station shown as text. Its Cashier selector offers active assigned Cashiers and Cashiers with regular sales in the Station and selected period, including transferred and inactive accounts. Options carry only ID and name. A foreign or unrelated Cashier ID yields no groups. Date presets and custom boundaries use Manila time.

Cashier Report is read-only and remains separate from Daily Reading. Its Print Cashier Report action sends the current authorized Station, period, and displayed Cashier groups to the Windows print dialog. Costing retains its existing role scope. POS F11 uses the same report view and hides the Print Cashier Report action for the Cashier role.
