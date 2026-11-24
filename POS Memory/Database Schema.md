# Database Schema — legacy field notes

> Phase 10.26 clean development schema (2026-11-24): the existing Item Delivery create migrations directly define status, sender/receiver notes, submitted/received timestamps, nullable receiver, `quantity_sent`, nullable `quantity_received`, and item receiver note. The temporary receiving alter migration was removed. `operational_notifications` has its own create migration. Privilege tables remain deprecated and inert.

> Phase 10.25 clean development schema (2026-11-17): MISC is stored on the existing `orders` table through `transaction_type` and three nullable audit fields. The old `misc_collections` table is removed. A clean migration creates one transaction source only; no forward alter migration is added.

> Phase 10.24 clean development schema (2026-11-16): `items.pos_shortcut` is nullable/unique. `orders` directly owns `customer_count`, `senior_count`, one nullable Senior identity (`senior_name`, `senior_id_number`), status, and full-void audit columns. No separate Senior identity table is needed. `order_item_voids` stores immutable quantity/amount/reason/actor/time rows linked to the Order and Order Item. Phase 10.25 supersedes the original standalone MISC schema. The owning create migrations contain current definitions; no Phase 10.24/10.25 alter migration remains.

> Phase 10.23H.5 schema (2026-10-26): active inventory quantity columns use `DECIMAL(12,2)` and runtime validation rejects a third fractional digit. `items.reorder_point` is defined directly in the original Items creation migration as `DECIMAL(12,2) NOT NULL DEFAULT 10.00`; the temporary forward-drop migration was removed before commit and the development database was rebuilt from the clean migration history. Historical User foreign keys remain restrictive and User deletion checks them before attempting a delete.

> Phase 10.23UI schema (2026-10-22): the original `users` creation migration defines required `sex VARCHAR(16)`. User Management validates the current values `male` and `female`; the field chooses local profile artwork and has no authorization meaning. The development database was rebuilt and seeded from the clean migration set.

> User lifecycle update (2026-10-26): `users.is_active BOOLEAN NOT NULL DEFAULT TRUE` is defined directly in the original Users creation migration and supports deactivation without deleting operational identity or orphaning history. The development database was rebuilt and seeded from the clean migration set.

> Phase 10.22B schema (2026-10-21): `monthly_end_reports` stores `station_id`, `created_by_id`, month, year, Draft/Finalized status, nullable finalizer and finalization time, timestamps, and a unique Station/month/year key. `monthly_end_report_items` belongs to a report and stores `item_id`, Item code/name/unit snapshots, `system_count DECIMAL(12,2)`, nullable `physical_count DECIMAL(12,2)`, timestamps, and a unique report/Item key. Header actors and Station use restrictive foreign keys; report items cascade only when their parent report is removed. These tables are historical count records and do not replace or update `station_items` or `inventory_movements`.

> Historical Phase 10.21 schema (superseded by Phase 10.24): `tax_settings` and nullable Order tax snapshots remain for compatibility. They are no longer active configuration; new Orders store `NON_VAT`, a null VAT rate, and final Amount Due as VAT Exempt Sales.

> Current scope decision (2026-10-09): the active schema no longer includes `consignees` or `users.consignee_id`. Consignee and Consignment Account functionality was removed after business reconciliation found no current use. The matching sections below are legacy evidence only. User and Customer records remain separate and active.

> Current implementation note (2026-09-30): The field list below is legacy discovery material, not the authoritative current schema. Refer to `backend/database/migrations` for the implemented tables. The original `create_orders_table` migration now defines nullable `cash_received` and `change_amount` for Credit Orders; `orders.customer_id` is nullable for Cash/Walk-in and references Customers. Credit checkout adds no separate Order or payment table. `station_items.quantity` remains the authoritative Station stock balance. The POS F7/F9/F10/F12 dialog follow-up adds one authenticated read endpoint and no database migration. See [[Architecture]] and [[HandOff]] for current behavior and the dated log.

<!-- withdraw table -->

withdraw_no ->int
release_by ->int
received_by ->int
date_withdrawn ->timestamp
created_at  ->datetime

<!-- withdraw_details table -->

withdraw_details_no
withdraw_no
item_id
qty


<!-- units table -->

unit_id ->int
unit_desc ->varchar(30)


<!-- station_items table -->

id ->int
itemid ->int
stationid -> int
qty > decimal



<!-- station table -->

station_id ->int
name ->varchar
location ->varchar
description ->varchar


<!-- spoilage table -->


spolaige_no ->int
item_id ->int
emp_id ->int
qty ->int
incident_date ->int
remarks ->longtext
created_at ->timestamp


<!-- receiving table -->

receiving_no ->int
receive_by -> int
date_received ->timestamp

<!-- receiving_list table -->

receiving_list_no -> int
reveiving_no -> int
pr_no ->int

<!-- receiving_list_details table -->

receiving_list_details_no ->int
receiving_list_no -> int
item_id ->int
qty -> int
price ->decimal
expiry_date ->datetime


<!-- promos table -->

promoid ->int
name ->varchar
img ->longtext
status ->bit(1,0)
date_at ->date_at


<!-- products table-->
prod_id ->int
name ->varchar
product_type_id ->int


<!-- producttype table-->
product_type_id ->int
category_name ->varhar


<!-- productcomposition table -->

pc_id ->int
prod_id ->int
item_id ->int
qty ->int
unit ->varchar



<!-- privilege table-->

priv_no -> int
desc ->varchar [Admin, Cashier, Stock Room Incharge, Clerck, Purchaser, Collector, Baggage]

<!-- priv_assignment table -->

pa_no ->int
priv_no ->int
emp_id ->int

<!-- price table -->

price_no ->int
item_id ->int
price ->decimal
created_at ->timestamp
is_active ->int
emp_id ->int

<!-- pr table -->

pr_no ->int
created_by ->int
approved_by ->int
status ->int
pr_type ->varchar
created_at ->timestamp

<!-- pr_details table -->

prdetails_no ->int
pr_no ->int
item_id ->int
qty ->int
price ->decimal


<!-- photoads table-->

AdID ->int
title ->varchar
Description ->text
Photo ->mediumblob

<!-- payment table -->

payment_no ->int
amount ->decimal
date_paid ->timestamp
desc ->varchar
order_no ->varchar
cust_id ->int



<!-- orders table -->

order_id ->varchar  e.g format [20231016100824606]
date ->timestamp
cust_id ->int
mop ->bit
station_id ->int
is_settled ->bit
cashier ->int
remit ->timestamp
remmited_by ->int


<!-- orderdetails table -->

od_id ->int
order_id ->varchar
prod_id ->int
qty ->int
qprice ->decimal

<!-- monthlyendreport -->

monthly_end_rep_id ->int
emp_id ->int
date_created ->timestamp
month ->int
year -> int


<!-- monthlyendreportdetails table -->

mer_details_id ->int
mer_id ->int
item_id ->int
physical_count ->int
system_count ->int

<!-- items table-->

id ->int
description ->varchar
itemcode ->varchar
unitbackup  ->varchar
reorderpoint ->int
units ->varchar


<!-- itemdelivery table -->

id_id ->int
date ->timestamp
station_id ->int
emp_id ->int
received_by ->varchar


<!-- itemdeliverydetails table -->

idd_id ->->int
id_id ->int
item_id ->int
qty ->int


<!-- employee table -->

emp_id ->int
name ->varchar
email ->varchar
pwd ->varchar
station ->int
is_web ->bit

<!-- customer table -->

cust_id ->int
EmpLast ->varchar
name ->varchar
EmpMI ->varchar
Gender ->varchar
Bday ->varchar
Address ->varchar
AppCode ->int
SalaryCode ->int
FundingCode ->int
EmplCode ->int
CoMaker ->varchar
Seq ->int
credit_limit ->varchar


<!-- consigeneeproduct table -->

cp_id ->int
con_id ->int
prod_id ->int

<!-- consignees table-->

con_id ->int
name ->varchar
contact_info ->int varchar

<!-- consigment -->

consign_id ->int
date ->datetime
con_id ->int
received_by ->varchar
station_id ->int

<!-- consignmentdetails -->

cd_id ->int
consign_id ->int
prod_id ->int
qty ->int
sellingprice ->decimal
unitprice ->decimal

<!-- consignmentpayment -->

cpay_id ->int
date ->timestamp
con_id ->int
emp_id ->int
amount ->varchar

<!-- conspaymentdetails -->

cpd_id ->int
cpay_id ->int
consign_id ->int
### Phase 10.22C reconciliation additions

`monthly_end_report_items` includes nullable `reconciled_at`, `reconciled_by_id` → `users.id`, and `reconciliation_movement_id` → `inventory_movements.id`. A reconciled discrepancy points to one signed ADJUSTMENT movement; that movement also points back through `reference_type = monthly_end_report_item` and `reference_id = monthly_end_report_items.id`. The original System Count, Physical Count, and Item snapshots are unchanged.
# Phase 10.23A Schema

- `users.role`: `admin`, `cashier`, or `accounting`.
- `customers`: `employee_number` nullable unique, `first_name`, `middle_name` nullable, `last_name`, `sex` nullable, `birth_date` nullable DATE, `address`, `credit_limit DECIMAL(12,2) DEFAULT 500.00`, `is_active`.
- `orders.or_number`: nullable unique for legacy compatibility; mandatory through checkout for every new sale. `orders.order_number` remains unique and dash-free.
- `credit_payments`: unique `payment_number`, Order FK, two-decimal amount, `paid_at`, optional description, recording User FK, timestamps. No duplicated Customer FK.
- `official_receipt_sequences`: Manila `sequence_date` primary key and locked `last_number` counter. It exists only to safely allocate one daily O.R sequence during concurrent checkout; it does not store Orders, deliveries, spoilage, or payments.

# Phase 10.24 Schema

- `items.pos_shortcut`: nullable unique unsigned integer maintained in Product Management.
- `orders`: adds `status`, nullable `senior_name`, `senior_id_number`, `voided_by_id`, `voided_at`, and `void_reason`.
- `order_item_voids`: Order/Order Item FKs, two-decimal quantity and amount, reason, voiding User, void timestamp, and timestamps.
- `orders.transaction_type`: `SALE` by default or `MISC`; indexed for report separation.
- `orders.misc_reference_number`, `misc_payer_name`, `misc_description`: nullable for regular Sales and required by checkout when `transaction_type = MISC`. The external reference is searchable and is not unique.
- MISC uses the existing Order Station, Cashier, Customer, payment, discount, amount, O.R, Item snapshot, and timestamp columns. There is no `misc_collections` table.
- Existing `tax_settings` and Order tax snapshots remain for history. New checkout is fixed Non-VAT and does not persist an active VAT rate.
