# Refund Management design

The preview expires after ten minutes and binds the operator’s role and Station. Refresh a stale preview before posting. Exact authorized recovery remains available for a committed request. See [[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]].

[[phases/10.29O.6G.4.1-financial-ui-simplification-lab-reset/CONTEXT|Phase 10.29O.6G.4.1]] replaces the prior manual labs with a clean Cash-only fixture. The pending notification was tested against a separate database copy. Production gates and historical compatibility remain.

[[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]] presents Cash Refunds without ordinary Credit settlement fields. Historical Credit adjustments continue to reconcile and remain visible when applicable.

[[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]] presents Cash-only eligibility, authoritative Original Sale / Total Refunded / Refundable Amount, Full and adjustable Partial selection, optional zero-default restock, signed review, and separate cash handover in the same dialog. Pending payout is resumable from authorized history. Historical Credit access and payouts remain scoped.

O.6G.2 implements Cash-only preview and new posting. Existing Credit Refunds stay visible, count in historical balances, and can be recovered by authorized exact replay. See [[phases/10.29O.6G.2-cash-only-refund-backend/CONTEXT|Phase 10.29O.6G.2]].

## Approved Cash-only revision

In O.R. Transactions, Pending Refunds opens the existing authorized queue. A yellow count appears only for a positive, unsearched pagination total at the current Station scope. Pending includes authorized unresolved historical payouts. Refreshes run after posting, successful handover, returning from history or details, and scope or session changes.

New Refunds apply to eligible unremitted regular Cash and Cash MISC. A completed remittance blocks new previews and posting, including previously signed requests. The server funds new payouts from the original Order’s unremitted Cash. This supersedes new Accounting-funded Refunds after remittance. Keep historical Accounting-funded and Credit records, authorized exact replays, payout evidence, reporting, and reprints. Historical pending payouts retain their separate capability gate. See [[phases/10.29O.6G.4.2-unremitted-cash-refunds-cashier-report/CONTEXT|Phase 10.29O.6G.4.2]].

## Historical design and implementation record

O.6F requires a current actor- and Order-bound preview for new Refunds and checks the current bearer token at the write boundary. See [[references/refund-security-verification]].

O.6E implements Refund-aware financial reporting. The economic adjustment, receivable reduction, pending obligation and confirmed cash handover are distinct measures. See [[phases/10.29O.6E-refund-financial-reporting-reconciliation/CONTEXT]] for report semantics and the remaining rollout gates.

Phase 10.29O.6A is an architecture and policy review. The authorized direction is to plan Refund Management. Eligibility, payout authority, allocation, and reporting below are proposals until approved. See [[phases/10.29O.6A-refund-business-rules-architecture/CONTEXT]] for repository evidence, acceptance tests, and the roadmap.

Phase 10.29O.6B establishes the Refund tables, Manila number, request fingerprint, and historical calculations. O.6C adds review, history, and drafts. O.6C.1 authorizes the first posting slice for Admin and assigned-Station Managers. Cashiers can review their own recorded transactions at their assigned Station. Posting defaults to disabled for workstations. See [[phases/10.29O.6C.1-debt-only-credit-refunds/CONTEXT]] and [[Database Schema]].

## Processing milestones

O.6D exposes shared Refund controls in O.R. and MISC transaction details. Preview uses the backend calculation without side effects. Electron reprints by Refund ID through the authorized detail API. See [[phases/10.29O.6D-refund-ui-receipt-printing/CONTEXT]].

| Milestone | Scope |
| --- | --- |
| O.6C.1 | Full and partial debt-only adjustments on completed, undiscounted regular Credit sales with no Void. An adjustment may fit a partially paid Order's outstanding balance. It must create no cash payout or restock. |
| O.6C.2 | Test-only Cash Refund and handover before remittance. A pending payout blocks that Order; a confirmed payout reduces eligible retained Cash once. Confirm operational funding, handover, actors and reconciliation before enabling. |
| O.6C.3 | Isolated collected Credit and remitted Cash. Credit reduces debt first. The server derives the `ACCOUNTING_REFUND_FUNDS` marker for a positive cash component and reuses the existing payout record. Completed remittances, original Credit Payments, and unrelated Cash remain intact. Actual payout still requires approved funding. |
| O.6C.4 | Isolated Senior Discounts using historical proportional allocation, Cash and Credit MISC, eligible partial Voids, and explicit stock disposition. Full Void and discounted Partial Void remain excluded. MISC Void stays unavailable. Positive restock writes a movement atomically at the original Station. |

Comprehensive Refund Management is the final goal. The O.6C.1 exclusions are interim boundaries. Admin, assigned-Station Manager, and Accounting may process future authorized scenarios under their approved roles. Cashiers begin with history access. Keep all cash payouts disabled pending stakeholder confirmation of funding, authority, actual handover, and reconciliation.

### Payout schema proposal

`refunds.cash_refund_amount` records the economic cash component. The O.6C.2 test-only `refund_payouts` design supports a single handover for that full amount. It records a funding source marker, actual disbursing User, payout timestamp, handover reference and separate confirmation UUID. A recorded confirmation is an operator attestation. Software cannot establish cash availability or undo physical handover. After an ambiguous response, check status and retry the same confirmation identity, without handing money over again. Confirm any need for split payouts, cancellation, evidence retention or correction before operational rollout.

## Refund and Void

Void corrects a sale and restores its reversed stock. Refund records a later adjustment against the original sale. Retain the original O.R., Order number, Station, cashier, date, payment and MISC details, item snapshots, and Senior Discount. Each finalized Refund has its own number, timestamp, actor, and reason. The proposal permits refunding the remaining eligible portion after a partial Void and blocks further Voids once a Refund posts. Both operations must check the same locked Order before changing any state. Full Void excludes the sale from Refund eligibility. Refund eligibility requires an eligible posted sale and verifiable historical amounts.

## Eligibility matrix

The limits below use the remaining eligible quantity and net amount from the calculation section. The proposed submitter is Admin globally or Manager at the recorded Station. Accounting can reduce assigned-Station receivables and may handle cash payouts only under an approved funding policy. Each eligible line defaults to zero restock and may accept an explicitly authorized resale quantity. Rows describing multiple conditions apply together.

| Order condition | Proposed eligibility and maximum | Financial and inventory effect | Approval dependency |
| --- | --- | --- | --- |
| Completed, unremitted Cash | Full or partial up to remaining quantity and net amount | Return eligible cash from an accountable source. Reduce pending remittance by attributable payout. Optional restock. | Cash funding and handover |
| Completed, unpaid Credit | Full or partial up to remaining quantity and net amount | Reduce outstanding only. Optional restock. | Credit allocation |
| Partially paid Credit | Same limits and collected-cash cap | Reduce outstanding first. Pay qualifying excess from an approved source. Optional restock. | Credit allocation and payout authority |
| Fully paid Credit | Same limits and retained-collections cap | Return qualifying retained collections. Optional restock. | Collection payout funding |
| Cash MISC | Excluded initially pending approval | If approved, apply Cash rules and preserve MISC metadata. Optional restock after explicit disposition. | MISC eligibility and treatment |
| Credit MISC | Excluded initially pending approval | If approved, apply Credit rules and preserve Customer and MISC metadata. Optional restock. | MISC eligibility and treatment |
| Senior-discounted sale | Full up to remaining net charge. Partial requires approved allocation. | Refund net value and track original discount share. Optional restock. | Partial allocation |
| Partially voided sale | Remaining quantity and net amount only | Leave prior financial and stock reversals recorded. Restock only newly returned stock. | Void interaction |
| Fully voided sale | Ineligible, zero | No payout, debt adjustment, or restock | Existing Void protection |
| Partially refunded sale | Full remaining or another partial up to remaining limits | Record only the incremental effect. Optional restock within new quantity. | Standard refund policy |
| Fully refunded or exhausted by combined adjustments | Ineligible, zero remaining | Read-only history | Standard refund policy |
| Remitted Cash | Block initially, pending funded payout policy | Any future payout is a separately attributable cash-out. Keep original remittance intact. | Funding, processor and Accounting reconciliation |
| Inactive Customer | Apply normal Credit limits and restrictions to historical Order | Reduce valid historical debt or return qualifying collections. No Customer reactivation. | Credit policy |
| Inactive Product | Allow eligible monetary adjustment within historical limits | Default to no restock. Block restock until resale eligibility and the recorded unit can be verified. | Restock policy |
| Transferred historical Cashier | Use original Order Station and normal limits | Preserve original cashier and record actual refund processor. | No additional approval implied |
| Foreign Station or missing assignment | Deny scoped users, zero writable quantity or value | No financial or stock effects. Admin uses the original Order Station. | Existing Station boundary |

| Role | Proposed Refund authority |
| --- | --- |
| Admin | Process and view across Stations, subject to approved payout and eligibility rules |
| Manager | Full approved operational authority at assigned Station without a second approval role |
| Accounting | Assigned-Station financial review, receivable adjustments, and cash payouts only within agreed authority and funding |
| Cashier | Recommend read-only history for own eligible orders through existing POS scope. Direct processing and approval workflows require a separate decision. |
| Production, Costing | No Refund processing or new Refund history access |

Use the original Order Station for every action. Return 409 for a missing required Station, 404 for a foreign protected record, and 403 for a disallowed role. Idempotency and receipt lookups use the same policy. Existing sidebar O.R. detail is available to Admin, Accounting, and Manager. Cashier uses the existing POS O.R. path with its own transaction visibility.

## Quantity, money, and discounts

- Use hundredths for quantities and integer centavos for money, with exact decimal or arbitrary-precision intermediates for large products of integers. Validate finite decimal strings and the existing DECIMAL(12,2) boundaries. Remaining line quantity is purchased less voided less refunded. Reject duplicate, foreign, zero, negative, excessive, and over-precision quantities. Full Refund selects all remaining eligible lines. Multiple partial refunds consume the same cumulative limits.
- Calculate each line's refundable gross base from stored `order_items.subtotal` less its recorded void amounts. Use the historical selling price for display and evidence. Confirm the sum of eligible line bases, the original stored discount and the Order's remaining net charge reconcile before posting. An unexplained discrepancy or unsupported historical discounted partial Void requires review.
- Proposed Senior Discount allocation assigns the original discount to remaining eligible lines in proportion to stored gross bases. Floor each centavo share, then distribute leftover centavos by largest fractional remainder with ascending Order Item ID as tie-breaker. Freeze the base per Order once the first Refund posts. Use the same basis for all later refunds and record the discount applied per line. A fully voided Order gets no allocation. The original discount formula and discount snapshot stay authoritative.
- For each line with eligible quantity Q and fixed net capacity N, the cumulative entitlement at refunded quantity x is floor(N × x ÷ Q). A new refund receives the change in cumulative entitlement, with final exhaustion giving exactly N. A ₱100.00 line of three units yields ₱33.33, ₱33.33 and ₱33.34. To snapshot the discount separately, use the same cumulative rule with the line discount as capacity. Gross attributable to a refund line is its allocated discount plus net refund amount. Zero-cent slices may record eligible returned quantities without a payout. Recheck the sum of previous and new net refunds against the original net charge after valid voids. Never recompute from current Prices or accept an operator-supplied monetary override.

## Settlement, inventory, and accountability

For Cash, the net adjustment equals money returned. An original ₱500 sale followed by a ₱150 Refund leaves ₱350 in sale proceeds. Cash tender and change remain historical. The initial policy should permit payouts only through an approved Station cash source with an identified processor, handover record, and reconciliation reference. Unremitted cash should decrease only by posted payout attributable to that original Cash Order. A fully adjusted zero-balance Order leaves the pending remittance queue. Existing remittance records stay immutable. Remitted Cash and collected Credit payouts need a separately approved treasury or Accounting funding and settlement process. Printed receipts and database events do not verify physical money delivery.

For Credit, define E as original net charge less voids and prior economic refunds, and P as immutable payments less prior refunds of collected money. Outstanding is max(E − P, 0). Split each new refund into min(refund, outstanding) as debt reduction and the remainder as money returned, capped at retained collections. A ₱500 Credit Order with ₱300 paid and a ₱250 Refund reduces debt by ₱200 and returns ₱50. After posting, adjusted charge and retained collections are both ₱250. An unpaid Order returns ₱0. A fully paid Order can return eligible retained payments under the approved funding policy. Keep payment history immutable and show payment activity, adjusted receivable, outstanding, and derived Refund status separately. An unpaid Order fully adjusted is closed by Refund. Global available credit stays max(saved limit − global outstanding, 0), across Stations. Cash returned affects retained collections and is not a second credit restoration. Credit Payment refunds do not reduce ordinary Cash-sale remittance.

Restock is optional per line and defaults to zero. Require 0 ≤ restock quantity ≤ refunded quantity, verify original Station and unit compatibility, and record mixed disposition when only part of the return is eligible. Staff apply the approved food safety and quality rules. Unopened acceptable goods and goods never handed over may be candidates. Consumed, spoiled, damaged, contaminated, or uncertain returns are excluded from sellable stock. A future positive `REFUND_RESTOCK` movement points to its `refund_item` through the existing reference fields, with actor and original Order Item link, and increments the authoritative Station balance exactly once. Zero restock creates no stock movement.

## Proposed schema and states

| Record | Proposed fields and constraints |
| --- | --- |
| `refunds` | ID, unique `refund_number`, restrictive `order_id`, `station_id`, `processed_by_id`, processor role snapshot, `scope` (FULL/PARTIAL), DECIMAL(12,2) `refund_amount`, `receivable_adjustment_amount`, `cash_refund_amount`, trimmed reason, UTC `refunded_at`, `created_at`, unique request UUID with canonical payload fingerprint. Index Order/history and Station/refund date. Enforce split sum and positive or zero permitted components. |
| `refund_items` | ID, restrictive `refund_id` and `order_item_id`, unique pair, DECIMAL(12,2) `refunded_quantity`, `allocated_discount`, `refund_amount`, and `restock_quantity`. Derive disposition from quantities. Read immutable Product identity, code, name, unit, and historical price from the original Order Item. |

Propose a dedicated transactional Manila-day counter keyed by business date for `REF-YYYYMMDD-######` with unique number enforcement. Follow the O.R. counter pattern using its own namespace and storage. Decide payout reference fields after funding approval. Two domain tables and the numbering counter suffice for the initial design. Store no separate discount allocation ledger if the immutable source and frozen Void boundary make allocation reproducible. Derive NOT_REFUNDED, PARTIALLY_REFUNDED, or FULLY_REFUNDED from refund lines and remaining eligible quantities. Keep Void status independent and display both where applicable. No normal edit, delete, or reversal operation on a finalized Refund.

## API, UI, and receipt

Propose `GET /api/orders/{order}/refund-eligibility`, `POST /api/orders/{order}/refund-preview` (read-only), `POST /api/orders/{order}/refunds`, `GET /api/orders/{order}/refunds`, and `GET /api/refunds/{refund}`. Typed receipt data can come from that authorized detail or a dedicated `GET /api/refunds/{refund}/receipt` projection if needed. Preview returns calculated amounts and a revision token. Submit posts scope, order-item IDs, quantities, restock quantities, trimmed free-text reason, preview revision, and request key. The server derives all actor, price, allocation, and payment amounts and rejects stale financial changes for explicit re-preview. A required reason can use a bounded free-text field, with examples in the UI. No reason administration module is needed.

Reuse O.R. lookup and Order detail. Show original date, O.R., Station, payment method, amount and remaining eligibility. Display item code, name, purchased and remaining quantities, historical price, refund quantity, restock quantity and computed line amount. Show total and applicable debt-reduction and cash-return amounts before a distinct final confirmation. Keep existing Void and receipt actions on their current authorized surfaces. History in Order detail lists multiple Refunds with their scope, number, timestamps, processor, reason, financial split, returned items and restock quantities. Clear previews and receipt context on account, role, or Station changes.

The internal Refund Voucher uses a dedicated typed, validated Electron print payload, the existing sandboxed print window, and Windows printer dialog. Include institution, Refund number, original O.R., Station, Refund date, original payment method, actual processor, line quantities and amounts, applicable debt reduction and money returned, and reason. Follow the standard italic Manila print timestamp at bottom left and actual Page X of Y at bottom right, with no redundant printed-by footer. Printer cancellation or repeated printing has no financial effect. The identifier and voucher are internal.

## Atomic processing and uncertain responses

Recheck the authenticated actor under lock before writing. Follow actor then Customer (Credit only) then Order then Order Items in stable order. Collect prior voids, refunds and payments after lock acquisition. Protect aggregate calculations against a stale consistent-read snapshot. For restock, lock Station before any inventory balance and lock balances by item ID, consistent with current production and spoilage coordination. Review all cross-path ordering and any missing-balance insertion under MariaDB before enabling. Allocate the Refund number, insert header and lines, and write stock/movements in one transaction. On failures roll back all effects. Print and physical payout are outside the transaction. Existing debt, remittance and Void queries must consume or honor posted adjustments before processing is enabled.

Require a unique server-enforced request identity. On the same authorized key and identical canonical payload, return the existing Refund without replaying effects. A different payload on the same key conflicts. Secure the lookup before returning any details, including after a Station or role change. After timeout, check history or the same key before any retry and retain the draft until the outcome is known. Give Accounting an operational payout log with reference, custodian, handover state and unresolved or denied cases before allowing funded refunds. A committed financial record is distinct from a confirmed physical handover. Avoid retrying payout based on a print or network response.

## Financial reporting proposal

| Surface | Proposed treatment |
| --- | --- |
| Daily Reading | Keep current sale-date posting, current Void treatment, and sales counts. Add Refund count and economic adjustment on the Manila Refund date. Subtract it once after the existing subtotal and Senior Discount rows. Allow a negative net value on a refund-only date. |
| Sales Report and Excel | Keep original sales and Void/Senior measures. Show Refund-date adjustment and resulting economic net separately, with Station, original O.R. reference, and processor filters or attribution. Avoid double-counting and keep export totals aligned. |
| Cashier Report | Preserve original selling Cashier and historical sold quantities. Reconcile Refunds through processor/date activity and a reference back to the original sale, without treating another employee's payout as the original Cashier's cash activity. |
| Dashboard | Keep original Cash, Credit and MISC populations. Use an explicit Refund-date economic adjustment for net sales, attributable cash payout for unremitted cash, debt reduction for outstanding, and actual returned Credit collections for a separate net-collections measure. Preserve gross collection history. |

For example, a December 8 sale of ₱500 and December 9 Refund of ₱150 retains the December 8 sale. The adjustment belongs to December 9. Reporting rollout includes prior-date, same-date, Refund-only and no-Refund fixtures.

## Policy decision register

| Policy | Classification | Recommendation and operational effect |
| --- | --- | --- |
| Original records, Station scope, existing Void restrictions, immutable payments/remittances | EXISTING_APPROVED_RULE | Preserve current protections and original ownership. |
| Separate Refund planning, historical values, required reason and immutable finalized history | NEW_APPROVED_REQUIREMENT | Use the phase brief's invariants for the design. |
| Cashier Refund authority | STAKEHOLDER_DECISION_REQUIRED | Own-history viewing initially. Manager handles approved processing at Station. |
| Accounting payout authority | STAKEHOLDER_DECISION_REQUIRED | Permit approved financial adjustments in assigned Station. Name payout authority explicitly. |
| Completed remittance | STAKEHOLDER_DECISION_REQUIRED | Keep history immutable and block the Refund until a separate funded payout process is agreed. |
| Cash source and handover | STAKEHOLDER_DECISION_REQUIRED | Identify source, custodian, evidence of payout, and reconciliation responsibility. |
| Credit allocation | STAKEHOLDER_DECISION_REQUIRED | Debt first, then return eligible retained collections from an approved source. |
| Debt-only Credit posting | APPROVED O.6C.1 | Admin and assigned-Station Manager may post completed undiscounted regular Credit Refunds within outstanding debt and without stock or cash effects. Enable only for isolated verification. |
| Partial Senior allocation | STAKEHOLDER_DECISION_REQUIRED | Deterministic allocation and cumulative rounding as above. |
| MISC eligibility | STAKEHOLDER_DECISION_REQUIRED | Hold initially. Enable each payment type only after settlement and audit review. |
| Void and Refund interaction | STAKEHOLDER_DECISION_REQUIRED | Allow eligible Refund after partial Void, block Void once a Refund posts. |
| Refund time window | STAKEHOLDER_DECISION_REQUIRED | Avoid a hardcoded interval until operations approve one. |
| Voucher acknowledgement | STAKEHOLDER_DECISION_REQUIRED | Use existing print flow. Approve acknowledgement and retention requirements with the funding policy. |
| Erroneous finalized Refund | STAKEHOLDER_DECISION_REQUIRED | Preserve the record and refer to Accounting for a future corrective workflow. |
| Stock disposition | PROPOSED_RECOMMENDATION | Default to no restock and require an explicit eligible quantity before posting. |

## Future Audit Logs

Plan events such as `refund.completed`, `refund.items_recorded`, `refund.receivable_reduced`, `refund.cash_payout_recorded`, `refund.inventory_restored`, and `refund.receipt_print_requested`. Record actual actor, role, Station, original O.R., Refund number, relevant before and after values, reason and event timestamp. Distinguish posting, physical handover and printer submission. Refund records themselves provide the transaction history before the separate Audit Logs phases.
