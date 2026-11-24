
---

# University HomeStay POS
## Product Requirements Document

> Phase 10.26 status (2026-11-24): Managers supervise one assigned Station across POS, inventory, operational history/reports, Customers, Monthly End, receiving, and Cashier accounts without global Admin configuration. Delivery staff use a focused Draft/submit/history workflow. Stock changes only after receipt confirmation using actual received quantity, with SHORT/MATCH/OVER results and recipient-scoped notifications.

> Phase 10.25 status (2026-11-17): POS F8 converts the current item cart into an audited MISC Order without disturbing it. MISC reuses normal Cash/Credit checkout, discounts, stock, O.R, and printing while remaining separate from regular Product Sales reporting. POS F11 and the Admin/Accounting Cashier Report show a Manila-aware, Station-scoped regular Product Sale table for every cashier with Item Code, Item Name, net Qty with Unit, historical Price, net Amount, and actual Product Total.

> Phase 10.24 status (2026-11-16): POS transaction controls include permanent Non-VAT checkout, one identified Senior per discounted sale, reasoned full/partial voids with audited inventory restoration, and optional Item shortcuts with an Alt+Z directory. Phase 10.25 replaces the original standalone MISC receipt path with Order-classified MISC checkout. Refund payout and reversal workflows remain deferred.

> Phase 10.23H.5 status (2026-10-26): The implemented POS protects quantity integrity with a two-decimal limit across inventory workflows, caps batch writes at 100 rows, and uses the internal Item Reorder Point for Low Stock across Dashboard, Station Inventory, and POS. Product Management neither displays nor accepts this threshold; editing belongs to a future dedicated Stock Threshold configuration UI. Password changes invalidate the affected User's sessions, desktop access tokens expire after 12 hours, the system prevents removal of the final Admin and preserves Users with history, Sales Excel export is memory-bounded, and the Login slideshow uses a flicker-free crossfade while respecting reduced motion.

> User lifecycle status (2026-10-26): User Management no longer deletes accounts. Admins deactivate/reactivate Users, inactive accounts cannot authenticate, deactivation revokes sessions, and historical operational identity is preserved.

> Phase 10.23UI status (2026-10-22): The shared navbar has an accessible profile dropdown using the User's stored Male/Female sex to select the supplied avatar. My Profile separates its identity row from left-aligned detail cards and provides an Edit icon. Any authenticated User can update their own name, email, sex, and optional confirmed password there, while role, Privileges, and Station remain Admin-controlled. The navbar shows the HomeStay logo, fixed product name, and right-edge profile menu containing Logout; non-POS pages share a compact institutional footer. The navigation-only Admin sidebar groups the long module list under stable headings. Privileges remain descriptive business assignments and do not grant Admin access.

> Phase 10.22D status (2026-10-22): Sales Report provides an Admin-only Export Excel action using the active period, Station, Payment Method, and search filters across all matching transactions. Finalized Monthly End detail provides an Admin-only Export Excel action containing its frozen inventory snapshot and reconciliation audit. Downloads are real styled `.xlsx` workbooks and do not change application data. Draft Monthly End reports cannot be exported.

> Phase 10.22B status (2026-10-21): Admin can create one Monthly End Inventory report per Station and month/year, enter and save physical counts, review derived variances, and finalize a completed count. Reports preserve the historical Item identity and System Count even when current inventory changes. All Station Items are included, while uncounted and zero remain distinct. Finalization records accountability and locks editing without changing operational inventory. Reconciliation, export, and formal printing are later phases.

> Phase 10.22A status (2026-10-21): Sales Report is an Admin-only historical reporting page sourced from completed Orders. It supports predefined Manila periods, inclusive Custom Range, Station, Payment Method, Search, full-filter summary metrics, 10/20/50/100 pagination, and read-only snapshot detail. The five metrics are Total Sales, Transactions, Cash Sales, Credit / Utang sales, and Senior Discounts. It does not modify operational data or provide export, charts, settlement, O.R assignment, or inventory reconciliation.

> Historical Phase 10.21 status (superseded by Phase 10.24): Tax Configuration originally held an inactive reference rate. Current checkout is permanently Non-VAT, has no active tax controls, and persists final Amount Due as VAT Exempt Sales for regular and Senior-discounted Orders.

> Current scope decision (2026-10-09): Consignee Management and Consignment Account Management are removed from the product after business reconciliation found no current use. User Management remains essential, and Customer Management continues to support Credit / Utang. The older Consignee and Consignment sections are historical discovery evidence, not current requirements. Any future return must begin with a newly confirmed workflow and scope.

> Phase 10.16 status (2026-10-01): **Complete.** Cash and Customer-linked Credit / Utang checkout are implemented. F3 Cash opens a Cash Received text dialog; F4 Credit opens Customer selection. The payment panel shows read-only Cash Received and Change, and Pay submits the sale. Current-Station Transactions (F7), Qty (F9), New Order (F10), and read-only Station Inventory (F12) open in place; Esc exits. Station-scoped AJAX Item search, streamlined cart controls, decimal quantity editing, and the receipt-style post-payment preview are complete. Receipt printer and Cash Drawer hardware, Discount, O.R Transactions, and F8 Credit Transactions remain future work. The sections below preserve their original product-planning context; see [[HandOff]] for the dated implementation log.

> Legacy-evidence clarification from Phase 10.11B: the non-goal "Delivery system" below referred to a broad delivery product scope. The narrower Item Delivery station stock workflow was implemented in Phase 10.13 with a reference distinct from POS `orders.order_number`. Consignment Account Management uses Users; traditional consignment transactions remain unconfirmed.

> Defines what the system should do from a business and user perspective.

### Project Documentation

- [[Architecture]]
- [[Rules]]
- [[Requirement]]
- [[HandOff]]
---

# 1. Product Overview

The University HomeStay POS and Inventory System is a Windows desktop application designed to modernize the existing POS and inventory management system.

The application will maintain the current business workflow while improving:

- Maintainability
- User interface
- Data consistency
- System organization
- Hardware integration
- Future extensibility

The first release will focus on reproducing the existing system.

---

# 2. Goals

## Primary Goals

1. Replace the existing Visual Basic desktop implementation.
2. Preserve the existing POS workflow.
3. Provide a clean Windows desktop application.
4. Use Laravel as the backend.
5. Use MySQL as the database.
6. Support receipt printing.
7. Support cash drawer opening.
8. Maintain employee, item, station, consignee, and order management.
9. Keep the system simple during the first development phase.

---

# 3. Non-Goals

The following are NOT part of the initial release:

- iOS application
- Android application
- Customer mobile application
- Public food ordering
- Online ordering
- Online payment
- Card terminal integration
- Customer accounts
- Loyalty system
- Delivery system
- Advanced analytics
- AI features
- Kitchen display system
- Multi-branch cloud architecture

These may be considered in future phases.

---

# 4. User Types

## 4.1 Administrator

The administrator manages system information and configuration.

Potential responsibilities:

- Manage employees
- Manage stations
- Manage items
- Manage consignees
- Manage consignments
- View orders
- View transactions

---

## 4.2 End User

The end user represents the employee/operator using the POS.

Responsibilities:

- Log in
- Access assigned station
- Search items
- Create orders
- Change quantities
- Process payments
- View appropriate transaction information

---

# 5. Dashboard

After successful login:

text
Dashboard

Employee
Items
Station
Orders
Consignee
Consignment


The dashboard serves as the main navigation area.


# 6. Employee Requirements

The Employee module must support:

### Fields

- Name
- Email
- Password
- Confirm Password
- Station

### Operations

- Search
- Add
- Update
- Delete

Employee-to-station assignment must be supported.

---

# 7. Item Requirements

The Item module must support:

### Fields

- Description
- Item Code
- Quantity
- Unit
- Price

### Operations

- Search
- Add
- Update
- Delete

Items must be searchable from the POS.

---

# 8. Station Requirements

The Station module must support:

### Fields

- Station Name
- Location
- Description

### Operations

- Search
- Add
- Update
- Delete

Users may be assigned to a station.

---

# 10. Consignee Requirements

The Consignee module currently contains:

### Fields

- Name
- Contact Number

### Operations

- Search
- Add
- Update

Delete is not currently visible in the existing interface.

The new system should not add delete functionality unless the actual business requirement confirms it.


# 11. Consignment Requirements

The existing Consignment screen currently shows:

- Name
- Email
- Password
- Confirm Password
- Station
- Consignee Name
- Add Consignee
- Search
- Add
- Update
- Delete

The exact business meaning and relationship of this module must be clarified before finalizing the database design.

### Important

Do not assume that `consignments` represents conventional inventory consignment records.

The existing interface must be analyzed with the actual users before implementing its final business rules.


# 12. Orders / POS Requirements

The POS must support:

- Search item
- Display matching items
- Add item to current order
- Display order items
- Change quantity
- Calculate subtotal
- Calculate total
- Select payment method
- Enter cash received
- Calculate change
- Complete payment
- Generate transaction number
- Save transaction
- Print receipt
- Open cash drawer

# 13. Payment Flow

Order
 ↓
Total Amount
 ↓
Payment Method
 ↓
Cash Received
 ↓
Change = Cash Received - Total
 ↓
Confirm Payment
 ↓
Save Transaction

The system must prevent payment completion when the cash received is insufficient.


# 14. Hardware Requirements

Initial hardware:

1 × Windows Computer
1 × Receipt Printer
1 × Cash Drawer


The receipt printer must support the selected printing method.

The cash drawer must be compatible with the selected printer or supported connection method.

Hardware compatibility must be verified before final implementation.


# 15. Initial Release Boundary

The first working release should successfully perform:


Login
 ↓
Dashboard
 ↓
Manage Items
 ↓
Create Order
 ↓
Process Cash Payment
 ↓
Save Transaction
 ↓
Print Receipt
 ↓
Open Cash Drawer


# 16. Future Expansion

After the desktop system is stable, the Laravel backend may support:

Customer Food Menu
        ↓
Responsive Web Application
        ↓
iOS / Android Application

The future customer system may display:

- Available foods
- Limited foods
- Special foods
- Prices
- Food descriptions
- Availability status

This is outside the initial release.
> Phase 10.22C status (2026-10-21): Finalized Monthly End details now show reconciliation counts, pending selection, a current-stock/result preview, and reconciliation audit details. Reconciliation changes live Station inventory through signed ADJUSTMENT movements while preserving the historical report. Generic adjustments, reversal, and exports remain deferred.
# Phase 10.23A Product Outcome

Accounting staff can sign in to a focused workspace, maintain Customers and Credit Limits, monitor outstanding Credit Orders, record partial payments, remit Cash sales, and review O.R transactions and Sales Reports without receiving inventory or User Administration access. Cashiers see available Customer credit during selection and receive clear server errors when a Credit sale exceeds the limit. Receipts lead with the automatically generated O.R Number while retaining the internal dash-free Order Number.
