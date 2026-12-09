# Customer Context

## Current Manager policy

[[phases/10.29O.4G-full-manager-operational-authority/CONTEXT|Phase 10.29O.4G]] supersedes the earlier O.4A–O.4F restrictions on Product creation, editing and approval, Production takeover and confirmation, global Customer Credit Limit editing, and local Production notifications. The earlier phase records describe their original behavior.


Manager and Accounting Customer Management displays Station outstanding and the shared Credit Limit. Managers can create Customers with an explicit limit or use the ₱500.00 default, edit the shared limit, and activate or deactivate the Customer. POS uses global available credit.

Customers use atomic first/middle/last names with derived display names, optional unique employee number, optional sex and birth date, one address, active lifecycle, and a two-decimal Credit Limit defaulting to ₱500.00. Outstanding equals persisted Credit Order totals minus Credit Payments; available credit is `max(limit - outstanding, 0)`. The POS F4 selector shows the Customer name, Available Credit, and Credit Limit without displaying the employee/customer ID. Inactive Customers cannot open new Credit sales but can settle historical debt.
