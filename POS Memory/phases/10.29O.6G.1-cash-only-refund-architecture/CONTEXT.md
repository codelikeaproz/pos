# Phase 10.29O.6G.1 — Cash-only Refund Architecture & Business Rules

## Status and decision

Architecture review complete. New Refunds will cover eligible regular Cash and Cash MISC transactions. Unpaid, partially paid and fully paid Credit, including Credit MISC, are outside the approved new Refund flow. Refund-driven debt reduction and restoration of available Credit end for new operations. Enforce the payment-method boundary in O.6G.2 before simplifying the UI in O.6G.3. This phase changes documentation only. Current source and default-disabled capability gates remain in place.

## Existing architecture and affected source

| Surface | Current implementation and planned boundary |
| --- | --- |
| Routes, authorization and gates | `backend/routes/api.php`, `RefundController.php` and `StoreRefundRequest.php` expose eligibility, preview, posting, history, detail, pending obligations and payout confirmation. `RefundPostingService.php` derives funding and locks writes; `backend/config/refunds.php` still includes the debt-only flag and the isolated Cash, accounting-funded and complete-eligibility flags. Admin has global scope, Manager uses the original Order Station, Accounting has assigned-Station review, and Cashier can read their own in-Station history. |
| Calculation | `RefundEligibilityService.php` reconciles recorded Order lines, Voids, prior Refunds and Credit Payments; `RefundDraftCalculator.php` produces the settlement draft using historical line values. The current debt-first split can create receivable reduction and a cash payout. A new Cash draft will have a zero receivable component and the full economic Refund as the cash obligation. |
| Void | `OrderVoidController.php` and `OrderVoidService.php` handle eligible sale corrections, with separate `order_item_voids` records and `VOID` movements. A posted Refund blocks an ordinary Void. The existing MISC, paid Credit, remitted Cash and Senior-discounted Partial Void restrictions stay in effect. |
| History and balances | `RefundResource.php`, `OrderDetailResource.php`, `Order.php`, `CreditMonitoringController.php`, `CustomerController.php` and `PosCheckoutController.php` use persisted Refund and receivable amounts. Retain historical fields and balance calculations. |
| Remittance and inventory | `SaleRemittanceController.php`, `SaleRemittanceResource.php` and `Order.php` enforce affected-Order holds and confirmed retained Cash deductions. `RefundPostingService.php` and `StationItemController.php` write and display linked `REFUND_RESTOCK` movements at the original Station. |
| Renderer and print | `RefundWorkspace.tsx`, `RefundDraftDialog.tsx`, `refundService.ts` and `refundIntents.ts` manage capability-driven UI, preview and same-session recovery. `OrderVoidActions.tsx` supplies a reference for item selection layout. `frontend/electron/ipc/printing.ts` and `refundDocument.ts` fetch, validate and print authorized Refund detail by ID. |

## Cash-only eligibility and business rules

- Accept eligible completed regular Cash and Cash MISC, with full, partial and repeated partial Refunds. Ordinary Refunds after Partial Void apply to the remaining eligible quantities and amounts for supported Cash sales. Fully voided sales, exhausted lines and unsupported discounted Partial Void combinations remain ineligible.
- Preserve the original Order, O.R., items, tender, change, actor, Station, pricing and Voids. Determine remaining quantity from the original quantity less effective Voids and prior Refunds. Require positive quantities, a reason and a current authoritative preview. Amounts must remain within the historical net eligible value.
- The operation records a financial adjustment under its own Manila Refund number and a cash obligation at its full net value. A confirmed payout records actual handover, actor, time and reference. Admin and assigned-Station Manager remain the implementation actors under existing gates. Accounting mutation authority still requires approval.
- Optional restock defaults to zero. Positive restock is bounded by the refunded quantity and requires an active, approved Product with a compatible historical Unit. Restore at the Order's original Station and retain the linked movement, actor and quantity in the Refund transaction. Returned food is never automatically approved for restock.

## Shared Void and Refund opportunities

Both workflows start with historical OrderItem identity, quantity, price, prior adjustments, recorded Station, actor authorization and a transaction that protects stock and finance. Reuse existing fixed-decimal conversion, line-quantity or selection logic only where the behavior matches. Review the lock ordering before extracting any shared read or write helper. Keep each service responsible for its eligibility, amount, record and movement.

Current Void calculates from the historical unit price and quantities, with existing full-Void and inventory behavior. Refund allocates stored line values and discounts cumulatively. Switching Refunds to Void arithmetic would lose residual-cent behavior. Keep `order_item_voids` and `refunds` as separate financial records and retain the prohibition on overlapping adjustments. The discontinued Credit Refund path does not expand Credit Void eligibility.

## Senior Discount

Keep integer centavos and quantity hundredths. Allocate the stored order discount to lines by historical weight using the existing deterministic remainder handling. Each partial Refund uses the difference between the cumulative allocations before and after the selected quantity. This preserves fractional quantities, exact sums and the final residual cent. For PHP 500 gross and PHP 50 stored discount, the complete eligible net Refund is PHP 450. Use historical price, recorded discounts and stored line amounts throughout.

## Employee workflow and handover

From original O.R. details for a regular sale or MISC details for Cash MISC, open **Process Refund**. Use the existing Partial Void table as the visual reference for selecting items, entering quantities and showing the remaining amount. Keep explicit optional restock, reason and server-quoted gross, historical discount and net Cash amount together. Remove Credit-specific inputs or totals from the new Cash draft when O.6G.3 is authorized.

Prefer one Refund dialog with two clearly labelled states. **Record Refund** persists the economic adjustment and pending obligation. The same dialog can then offer **Confirm Cash Handover** with an explicit attestation and reference once cash has actually been returned. Keep the existing separate API calls, keys and audit values. The user can leave the obligation pending and recover it from Refund History or Pending Refund Payouts. Show **Refund Record** while cash is pending and **Refund Receipt** after confirmation. Preserve authorized reprints of old debt-only and confirmed Credit documents using their stored facts.

A lost response must lead to status lookup or retry with the same request identity. After a renderer restart or loss of session, reconcile via authorized history. Require human reconciliation when physical handover is uncertain. Neither posting nor a successful economic write should mark Cash as returned.

## Cash remittance and funding

Before remittance, a pending retained-Cash obligation holds only the affected Order. Once confirmed, deduct it exactly once from its eligible retained Cash. After completed remittance, retain the separate accounting-funded obligation and preserve the original remittance amount and history. No deduction against unrelated sales. Post-remittance availability remains gated until funding and disbursement authority are approved. Preserve pending obligations and actor attribution even when gates are closed.

## Historical Credit compatibility and database impact

A read-only aggregate on the configured local MySQL schema `uh_pos_2026` found 0 Refund headers, 0 Refund Items, 0 Credit Refunds, 0 receivable adjustments and 0 payout records. The removed manual test lab is outside this inventory. Other databases and backups were not inspected; O.6F covered historical Credit scenarios with isolated fixtures.

Retain the existing tables, relationship constraints, number sequences, amount components, payout funding values, request identities, reports and inventory references. No migration, data backfill or data cleanup is required. A blanket schema constraint on `payment_method` or zeroing `receivable_adjustment_amount` would conflict with valid historical data elsewhere.

O.6G.2 should block new Credit preview and posting at the server boundary and recheck the original payment method after the Order lock. A combined accounting-funded flag must not make Credit eligible for new posting. Deactivate the debt-only posting branch and its configuration only after verifying its consumers. Retain legacy settlement reads, balance adjustments, history, and secure documents. Preserve recovery of a committed result through authorized history. Separate the new Cash posting predicate from legacy history and payout checks. Any outstanding legacy Credit payout remains a visible obligation; its closure requires an approved historical reconciliation procedure and continued authorization. Existing confirmed payouts remain immutable.

Before any later code or schema deletion, inventory each deployment and import target with a read-only aggregate, including Credit balances and pending obligations, and test with populated historical Credit fixtures. Manual test schema absence or zero local rows does not establish absence elsewhere.

## Financial reporting impact

| Module | O.6G.4 boundary |
| --- | --- |
| Daily Reading | Deduct new Cash Refunds and applicable historical Refunds on their Manila posting date. Preserve original sales counts, Refund header counts and existing Senior/Void basis. |
| Admin and Manager Dashboard | Keep category and economic net-sales reconciliation. Keep live retained Cash and pending hold figures distinct. |
| Sales Report and Excel | Keep original Order metadata, actual Refund and payout actors, independent event dates and committed historical Credit adjustments. Preserve exact cells, current Station scope and formula-safe text. |
| Cashier Report | Retain item and price snapshots and original Cashier attribution separately from Refund processor. Existing and future Refunds retain their recorded posting dates. |
| Credit Monitoring | Keep effective historical Credit, payments and all existing debt reductions. Show pending or confirmed historical Credit payouts on the established basis. New Cash operations create no changes to Credit balances. |
| Customer Management and checkout | Maintain global Credit capacity and scoped outstanding balances derived from historical reductions. Prevent new Refunds from restoring Credit. |
| Accounting Collections | Gross Credit Payments and confirmed historical Credit payouts keep their own reporting dates and net collection treatment. New Cash payouts stay outside Credit collection cash flow. Retain visible outstanding obligations. |
| Sale Remittance | Keep the held, eligible and actually remitted measures separate. Deduct confirmed eligible unremitted Cash once and preserve completed history. |
| O.R. Transactions and MISC Orders | Present a new Refund action only on server-eligible Cash transactions. Retain authorized historical Refund detail for Credit and Credit MISC. |
| Station Inventory | Keep the live Stock balance authoritative and show each recorded Refund restoration once, even if original history came from Credit. |
| Refund documents | Pending Cash prints a Record, confirmed Cash prints a Receipt. Legacy documents retain their status and stored debt/cash amounts. Preserve authorized refetch and typed IPC. |

Posting date drives economic Refund reporting; confirmation date drives cash flow. Preserve original transaction counts, Station and actors, date filters, negative periods, report snapshots and current versus historical balance semantics. Keep historical adjustments visible when posting is gated.

## Security and regression acceptance

Preserve actor- and Order-bound HMAC previews, stale preview rejection, current bearer and role revalidation, original-Station scope, lock ordering, atomicity, distinct Refund/payout idempotency, history recovery, and authorized Electron IPC. Retain spreadsheet escaping and session isolation. Test denied Credit for unpaid, partially paid, fully paid, and MISC, including with all current flags enabled, with no financial or stock side effects. Cover same-key recovery, old Credit balances and receipts, Concurrent Void/Refund, Cash remittance, Senior residual cents, and restock concurrency. Keep operational controls off while verification is incomplete.

## Sequence and outstanding decisions

1. **O.6G.2** — Enforce Cash-only posting and preview, simplify new settlement, preserve historical Credit reads and tests.
2. **O.6G.3** — Simplify the Cash Refund UI and documents using the Partial Void layout as a reference. Keep the explicit handover state.
3. **O.6G.4** — Verify reports, Excel, collections, remittance and mixed historical data together.
4. **O.6G.5** — Perform manual UI and final acceptance on an explicitly authorized isolated environment.

Remaining decisions cover pre- and post-remittance funding, disbursing authority, any Accounting mutation authority, historical pending Credit obligations, handover evidence and Customer acknowledgement, reconciliation, returned Product disposition, and correction of finalized Refunds. These do not block technical Cash-only enforcement under disabled operational flags in O.6G.2. They do block operational activation. O.6G.2 is ready for explicit direction. Audit Logs and later phases remain on hold. BIR 10.30 remains on hold.
