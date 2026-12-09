# Phase 10.29O.4D — Manager Accounting Operations

## Status and baseline

Implemented on the O.4A–O.4C worktree. Manager uses the existing shared Accounting operations within the assigned Station.

## Station authority and payments

The Manager can review Credit Monitoring and immutable payment history, then record partial and full payments on eligible regular Credit and Credit MISC Orders. Scope comes from the original Order’s Station. Missing Station returns HTTP 409. Foreign Orders return HTTP 404. Admin retains global authority. Accounting stays Station-scoped. Cashier, Production, and Costing cannot record receivable payments.

The shared transaction locks the Manager’s User row for a current role, active status, and Station recheck. It then locks the Customer before the Order. The Customer lock serializes payment with Credit checkout across Stations. The Order lock coordinates payment with competing payments and voids. Positive amounts are validated to two decimal places and cannot exceed the locked Order’s net outstanding. The Payment Number and Manila payment timestamp use the existing format and behavior. The actual authenticated processor is recorded on the payment. The original sale retains its Cashier. Inactive Customers can settle eligible debt.

## Customer Management and global limits

The Manager can continue existing shared profile and activation operations. Management shows assigned-Station outstanding and the existing global Credit Limit. Manager creation uses ₱500.00 and Manager limit edits are rejected. POS has a dedicated active-Customer lookup and displays global available credit for the existing checkout check. The lookup omits the globally aggregated outstanding balance. Additional global Customer authority requires stakeholder approval.

## Accounting collections, reports and remittance

Accounting collections include Manager payments by original Order Station and Manila business day. Outstanding reflects posted payments. Cashier Report, Sales Report, Daily Reading, and Manager sales KPIs continue to report the original sales. Sale Remittance continues to use eligible Cash Product and MISC transactions. Repayment creates an immutable payment record without a sale or inventory movement.

## Frontend and session

The shared dialog validates on the server, prevents overlapping submissions, refreshes the scoped balances and displays the actual processor. An uncertain response requires checking refreshed payment history before the next submission. Payment corrections and durable retry idempotency are deferred. Existing role routes and account-scoped workspace state remain in use.

## Database

No migration. Existing Orders, Credit Payments, Customer limit and actor relationships support the phase.

## Verification

- Focused Accounting and Manager Station checks passed on SQLite and MariaDB with 15 tests and 258 assertions per engine.
- Full Feature suites passed on SQLite and MariaDB 10.4.32 with 271 tests and 2,816 assertions per engine. This includes User Management, Production and Costing, the Spoilage backdate regression, Daily Reading and report tests.
- All 15 frontend and Electron tests passed. TypeScript, the Electron build, Pint and git diff --check passed.
- Graphify rebuilt with 3,102 nodes, 7,562 edges and 192 communities.

## Actual MariaDB concurrency

Independent connections waited in InnoDB in a disposable schema. Manager versus Accounting payment returned HTTP 201 and 409 on the same receivable, leaving ₱20.00 outstanding and exactly one processor. Full void won its concurrent race against Manager payment, restoring stock once and rejecting the payment. In the cross-Station Credit checkout race, payment released capacity before checkout acquired the Customer lock. Both returned HTTP 201, leaving ₱430.00 globally outstanding against the ₱500.00 limit. A Manager reassigned while waiting for the User lock received HTTP 409 and wrote no payment. Persisted Payment Numbers were unique.

## Live Electron results

Signed in through native Electron with disposable test accounts and an isolated SQLite API. Verified Manager Station receivables, rejection of an overpayment, one POST on a double-click, partial and full settlement, paid history and actual processor. Simulated a lost response after a Credit MISC payment committed. Refreshing history recovered the payment without another POST. Verified the Manager’s Customer Management limits, POS global available credit, Cash-only Sale Remittance list, Sales and Cashier Reports, and Accounting collections of ₱380.00. Logout cleared the financial workspace. Costing had no Credit Monitoring control.

## Open policy decisions

Global Manager credit-limit edits and any further shared Customer master authority require approval. Durable payment retry idempotency and payment corrections remain deferred.

## Next phase

O.4E — Manager Navigation & Dashboard Reconciliation, including Daily Reading follow-up. BIR 10.30 remains on hold.
