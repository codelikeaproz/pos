# Phase 10.29N.1 — Accounting Dashboard KPI Refinement

The Accounting Dashboard previously rendered ten cards for credit status, collections, MISC activity, and Customer counts. It now renders exactly four cards in the existing responsive dashboard grid.

| Card | Backend calculation | Supporting text |
| --- | --- | --- |
| Outstanding Receivables | Positive effective Credit balances after payments, including Credit MISC. Fully paid and fully voided Orders contribute zero. | Total remaining balance |
| Collections Today | Actual Credit Payments using the Manila business date. The secondary value covers the Manila month through the end of the current day. | This month |
| Customers With Balance | Distinct Customer IDs among positive in-scope receivables. | Customers with outstanding debt |
| Unremitted Cash Sales | Net amount of eligible unremitted Cash Product and Cash MISC across all dates. Fully voided and remitted Orders are excluded. Partially voided Orders contribute their remaining value. | Awaiting remittance |

The existing Accounting Dashboard endpoint returns exact two-decimal display strings from server aggregation. Receivable cents and distinct Customers share one query. Daily and month-to-date collections share one payment aggregate. The unremitted KPI reuses the cash remittance list scope and the existing effective Order amount SQL. Existing response fields remain available for compatibility.

Accounting uses the authenticated Station for every financial calculation. A foreign Station parameter cannot change scope, and missing Station returns 409. Admin retains its existing global access. No changes to financial write paths, role permissions, schema, or global credit-limit enforcement.

The two-Station fixture covers mixed payment and void states, shared Customer identity, Manila date and month boundaries, exact cents, older unremitted Orders, and empty data. Live Electron review remains pending. Phase 10.29O is on hold pending Accounting feedback.

Focused SQLite and disposable MySQL each passed 69 tests and 848 assertions. The full Laravel Feature suite passed 248 tests and 2,207 assertions. Pint, 11 frontend/Electron tests, TypeScript, and the Electron production build passed. Graphify refreshed to 2,200 nodes, 6,169 edges, and 136 communities.
