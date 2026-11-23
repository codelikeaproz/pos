# Accounting Context

Accounting is a system role, not a business Privilege. It owns a separate credit/collection Dashboard and may use Customer Management, Credit Monitoring/payments, O.R Transactions, Sale Remittance, and Sales Report/export. It cannot use Admin configuration, inventory, Product, User, Station, Tax, or POS APIs. Admin retains all existing capability plus the shared Accounting modules.

Phase 10.24 removes active Tax Configuration. Phase 10.25 stores item-based MISC as Orders created only through POS F8 checkout. Accounting may list/review MISC Orders and sees separate MISC KPIs, but cannot create a second amount-only receipt. Cash MISC is remittable; Credit MISC contributes to Customer debt and Credit payments. Regular Sales and Cashier reports exclude MISC. Accounting also receives the Station-selectable Cashier Report.
