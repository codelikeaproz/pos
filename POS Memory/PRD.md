

Cash Refund acceptance requires a fresh signed preview and separate physical handover confirmation. New Refund requests against remitted Cash or Credit are rejected. See [[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]].

The isolated Refund Lab is the current manual review environment. New Refunds require eligible unremitted Cash or Cash MISC. Cashier Report, Sales Report, and Sale Remittance use the approved employee-facing summaries. Historical Credit and Accounting-funded Refunds retain separate regression coverage. See [[phases/10.29O.6G.4.2-unremitted-cash-refunds-cashier-report/CONTEXT|Phase 10.29O.6G.4.2]].

[[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]] keeps ordinary Credit reporting compact and retains historical Refund detail when it is meaningful. Developer review of financial reports remains pending.

The Cash Refund dialog and receipt are implemented in [[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]]. Manual user acceptance and operational activation remain pending.

O.6G.2 implements the Cash-only posting boundary and preserves historical Credit balances. O.6G.3 implements the simplified Cash Refund dialog and receipt.
Refund Management is being narrowed to eligible Cash transactions, including Cash MISC, with verified handover and optional explicit stock restoration. Historical balances and records remain authoritative. [[phases/10.29O.6G.1-cash-only-refund-architecture/CONTEXT|Phase 10.29O.6G.1]] defines the scope of the upcoming implementation.


Refund workflows remain gated pending operational acceptance. O.6F technical evidence and limitations are in [[phases/10.29O.6F-refund-security-final-verification/CONTEXT]].

Phase 10.29O.4F records acceptance for implemented Manager capabilities at the assigned Station. Supervisory and global master-data exceptions require separate policy decisions. Physical printing, backup restoration, and a supported legacy migration remain deployment verification items.

Phase 10.29O.4E gives Managers a complete Station workspace with eight Dashboard KPI cards and authorized Daily Reading and Cashier Report printing. Pending Production and Active Cashiers remain separate operational measures. Manager Sales Report exposes its existing Station-scoped Excel export.

Phase 10.29O.4D lets a Manager record repayments for their Station during an Accounting absence. Payment history names the actual processor. Collections count in the appropriate Station’s Accounting totals. Original sales and quantities continue to drive reports and inventory.

Phase 10.29O.4C lets Managers cover Station Product requests, Price management, and Production recording and confirmation during staff absences. The shared Product master and cross-Station policy remain protected. Another authorized User must approve a Manager’s Product request and confirm their Production submission.

## Manager operational continuity

During employee absences, a Manager can carry out supported subordinate duties at their assigned Station. Manager authority includes shared Product and Customer master operations, draft takeover and self-confirmation, with actual actor attribution and existing validation.

Phase 10.29O.2 gives authorized users one five-column Cashier Report for eligible regular and MISC item sales across Cash and Credit / Utang. It uses recorded Cashier, Station, and historical item values. Daily Reading remains the net transaction report with a separate MISC category. See [[references/cashier-report]].

Phase 10.29O records release verification, stakeholder acceptance, and deployment prerequisites in [[phases/10.29O-end-to-end-verification/CONTEXT]].

Phase 10.29L gives Costing read-only Cashier Report access under Reports, separate from Daily Reading. Item quantities and selling prices come from historical sales.

Phase 10.29K reconciles Accounting reports, collections, and remittance to the assigned Station while retaining global Customer profile and credit-limit management.

Historically, Phase 10.29J introduced Daily Reading printing for Admin and Costing. The current document uses the shared Manila timestamp and page numbering described in O.6.

Phase 10.29I provides Admin and Costing with a Daily Reading for one Station and Manila date, showing counts and net amounts for Cash / Product Sale, Customer Receivable, and MISC.

Phase 10.29H gives Production and Costing persistent notices with links to their authorized Production history. The original recorder sees whether confirmation included variance and can review finalized quantities and notes.

Phase 10.29E lets Production users record and submit their own Station’s drafts, including their own Pending Products. Submission freezes reported data without posting inventory. Products must be active and approved before confirmation.
---

# University HomeStay POS

O.6C.4 adds historical Senior Discounts, MISC, eligible partially voided Orders, and explicitly selected restock to the isolated Refund backend. The economic adjustment, confirmation, and inventory movement remain attributable to the original sale. Refund UI, receipt printing, report reconciliation, and operational approval follow. See [[references/refunds]].

## Phase 10.29O.6 — Stakeholder Feedback & Print Standardization

Part C of [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]] requires uppercase Item Codes and Item Names. The shared form uppercases both fields immediately and Laravel normalizes them before validation and on save. The `items:normalize` command updates existing Item master codes and names in place and stops if codes would collide. Historical snapshots and Product identity are preserved.

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].


## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


> Phase 10.29D business revision (2026-12-03): the former Item Delivery interpretation is superseded. Production records what its assigned Station produced; Costing at that Station confirms the verified quantity. The canonical states are Draft, Pending Confirmation, Confirmed, and Confirmed with Variance. Reported quantity has no inventory effect; confirmed quantity is the future/active posting authority. Admin remains global, Manager is not a confirmer, and Product approval plus Station Price remain separate concerns.

> Phase 10.29B business revision (2026-12-02): one global Product may have different approved selling prices at different Stations. Price history and activation are independent per Station/Product. Admin has global Station control; Costing has own-Station control; POS consumes only its Station's active Price. Cost, margin, markup, Product approval, Production confirmation, and Daily Reading remain outside this phase.

> Phase 10.29A business revision (2026-12-02): the former Delivery user concept is now Production, and Costing is added as a separate Station-scoped role. Admin is the only global role. Manager, Cashier, Accounting, Production, and Costing operate under their assigned Station. Costing calculations remain outside the POS; only approved selling prices will be stored in later work.

> Phase 10.28G status (2026-11-26): An active target-Station Manager receives a submitted Delivery notification and the original sender receives the committed receipt result. Each user sees only their own notifications. Delivery sees own history, Manager sees submitted/finalized records for the assigned Station, and Admin sees global history. Finalized detail preserves sender, receiver, timestamps, notes, Item snapshots, sent/received quantities, and signed variance.

> Phase 10.28F status (2026-11-25): Pending receipt shows live SHORT/MATCH/OVER variance and required discrepancy notes. Finalized details remain read-only. Inventory increases by actual received quantity at the frozen destination; zero received records the discrepancy without creating stock or a zero movement.

> Phase 10.28E status (2026-11-25): Item Delivery has one explicit, irreversible send/receive lifecycle: Draft, Pending Receipt, then Received or Received with Variance. Send confirmation freezes the Draft after server revalidation. Target-Station receipt posts actual received quantities and stock movements as one transaction. Duplicate transitions and repeated inventory effects are rejected.
## Product Requirements Document

> Phase 10.28B status (2026-11-24): Managers receive a Cashier Management experience for their assigned Station. They can maintain Cashier identity/password and active status, but cannot select another Role or Station or discover/manage another Station's accounts. Admin global User Management remains unchanged.

> Phase 10.28D status (2026-11-25): Delivery is a focused sender role using the normal User/Sanctum account. It needs no assigned User Station; each Draft selects its destination. Delivery sees and manages only its own sender-side records, may read only the Station/Item options needed for preparation, cannot confirm receipt, and has no POS, financial, reporting, customer, inventory-management, or User-management access.

> Phase 10.28A status (2026-11-24): a Manager is an operational supervisor for one assigned Station. The API, not the frontend, determines that Station from the authenticated User. Another Station ID or direct foreign Order ID cannot expose or mutate another Station's data. Admin remains global and the other fixed roles retain their existing boundaries.

> Phase 10.26A current-state clarification (2026-11-24): The product has no active Privilege or Privilege Assignment feature. Authorization, navigation, profile presentation, and API access use fixed `users.role` values only. Legacy Privilege tables remain inert and must not be interpreted as configurable RBAC.

> Phase 10.27 status (updated 2026-11-26): Monthly End Inventory and its dependent Inventory Reconciliation are inactive. Navigation, pages, APIs, exports, active tests, and their table-creation migration have been removed without adding a replacement workflow. Current inventory operations remain Station Inventory, Delivery receiving, Spoilage, SALE deduction, and VOID restoration. Earlier 10.22B/10.22C and Monthly End export descriptions below are historical only.

> Phase 10.26 status (2026-11-24, updated by Phase 10.27): Managers supervise one assigned Station across POS, Station Inventory, operational history/active reports, Customers, receiving, and Cashier accounts without global Admin configuration. Delivery staff use a focused Draft/submit/history workflow. Stock changes only after receipt confirmation using actual received quantity, with SHORT/MATCH/OVER results and recipient-scoped notifications. Monthly End is no longer active.

> Historical Phase 10.25 status (2026-11-17): POS F8 converts the current item cart into an audited MISC Order and reuses checkout, discounts, inventory, O.R, and printing. The original Cashier Report covered regular Product Sales. See [[phases/10.25-misc-cashier-report/CONTEXT]] for the original scope and [[references/cashier-report]] for current coverage.

> Phase 10.24 status (2026-11-16): POS transaction controls include permanent Non-VAT checkout, one identified Senior per discounted sale, reasoned full/partial voids with audited inventory restoration, and optional Item shortcuts with an Alt+Z directory. Phase 10.25 replaces the original standalone MISC receipt path with Order-classified MISC checkout. Refund payout and reversal workflows remain deferred.

> Phase 10.23H.5 status (2026-10-26): The implemented POS protects quantity integrity with a two-decimal limit across inventory workflows, caps batch writes at 100 rows, and uses the internal Item Reorder Point for Low Stock across Dashboard, Station Inventory, and POS. Product Management neither displays nor accepts this threshold; editing belongs to a future dedicated Stock Threshold configuration UI. Password changes invalidate the affected User's sessions, desktop access tokens expire after 12 hours, the system prevents removal of the final Admin and preserves Users with history, Sales Excel export is memory-bounded, and the Login slideshow uses a flicker-free crossfade while respecting reduced motion.

> User lifecycle status (2026-10-26): User Management no longer deletes accounts. Admins deactivate/reactivate Users, inactive accounts cannot authenticate, deactivation revokes sessions, and historical operational identity is preserved.

> Phase 10.23UI status (2026-10-22): The shared navbar has an accessible profile dropdown using the User's stored Male/Female sex to select the supplied avatar. My Profile separates its identity row from left-aligned detail cards and provides an Edit icon. Any authenticated User can update their own name, email, sex, and optional confirmed password there, while role, Privileges, and Station remain Admin-controlled. The navbar shows the HomeStay logo, fixed product name, and right-edge profile menu containing Logout; non-POS pages share a compact institutional footer. The navigation-only Admin sidebar groups the long module list under stable headings. Privileges remain descriptive business assignments and do not grant Admin access.

> Historical Phase 10.22D status (2026-10-22): Sales Report Excel export remains active. The former Monthly End export described here was removed from active runtime by Phase 10.27 and is stakeholder-deferred.

> Historical Phase 10.22B status (2026-10-21): The internally implemented Monthly End workflow is stakeholder-deferred and absent from active runtime under Phase 10.27. Its historical behavior remains design evidence only.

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
> Historical Phase 10.22C status (2026-10-21): The former Monthly End-based reconciliation UI and API are stakeholder-deferred and absent from active runtime under Phase 10.27. This section is historical evidence only.
# Phase 10.23A Product Outcome

Accounting staff can sign in to a focused workspace, maintain Customers and Credit Limits, monitor outstanding Credit Orders, record partial payments, remit Cash sales, and review O.R transactions and Sales Reports without receiving inventory or User Administration access. Cashiers see available Customer credit during selection and receive clear server errors when a Credit sale exceeds the limit. Receipts lead with the automatically generated O.R Number while retaining the internal dash-free Order Number.
