# Refund security verification

In O.6G.5, the signed preview gained an expiry and operator role and Station binding. Independent MySQL lock tests and the ledger audit are recorded in [[phases/10.29O.6G.5-cash-refund-final-acceptance/CONTEXT|Phase 10.29O.6G.5]].

[[phases/10.29O.6G.3-simplified-cash-refund-ui-receipt/CONTEXT|Phase 10.29O.6G.3]] retains separate request identities and rejects stale review. When a payout response is lost, the dialog checks the authorized current status and retries only the same intent when needed. Physical handover must be reconciled before further cash is returned.

O.6G.2 retains the controls documented below. New Credit preview and posting are denied. That restriction preserves authorized exact replay of committed Credit operations and existing historical payout gates. See [[phases/10.29O.6G.2-cash-only-refund-backend/CONTEXT|Phase 10.29O.6G.2]].

## Actual findings and corrections

| Finding | Severity | Root cause and effect | Correction and regression |
| --- | --- | --- | --- |
| O.6F-01 | High | Posting accepted a missing preview and compared only an optional, unsigned settlement hash. A caller could bypass explicit review or a stale financial decision. | New posts require a server HMAC bound to actor, Order, draft and funding. Same-key recovery still resolves the original committed result through current authorization. Tests check missing, stale and different-actor previews, recovery, payment, Void and remittance races. |
| O.6F-02 | Medium | The write boundary rechecked role, active status and Station, but it trusted the bearer token loaded before the transaction. A revocation could occur while an authorized operation waited on locks. | Reload the persisted bearer token under a shared lock after checking the actor. An independent InnoDB probe revoked the token before the waiting operation resumed and verified HTTP 401 with no Refund row. |
| O.6F-03 | Low | Refund write preflight could validate fields or check a capability before checking the original Order Station. | Apply the current Station boundary first. Unauthorized foreign Order preview and posting return the same denial even with an empty body. |
| O.6F-04 | Medium | The Refund document validated individual values and rendered a title from status, but did not verify that amounts and status agreed across the snapshot. | Fail closed on incompatible amounts, line totals, or cash state, using integer cents. Keep escaping and add a document CSP. IPC tests reject inconsistent payloads before any print window opens. |

The review focused on Refund-specific runtime source, persistence constraints, API/IPC contract tests and observed races. It is not a general security certification. The validated mutation extracts supported fields and derives actor, original Order, Station, quantities, pricing, funding and all money on the server. There are no Refund or payout edit/delete routes. Unknown top-level values cannot override stored values and invalid line keys fail validation.

## Role and Station authorization

| Action | Admin | Manager | Accounting | Cashier | Production / Costing |
| --- | --- | --- | --- | --- | --- |
| Eligibility | Global | Assigned Station | Assigned Station | Denied | Denied |
| Preview, post, confirm payout | Global, subject to gates | Assigned Station, subject to gates | Denied | Denied | Denied |
| Refund history, detail and authorized document | Global | Assigned Station | Assigned Station | Own Order at assigned Station | Denied |
| Pending payout queue | Global or selected Station | Assigned Station | Assigned Station | Denied | Denied |
| Financial Sales Report and Excel | Global or selected Station | Assigned Station | Assigned Station | Denied | Denied |
| Related reports | Existing Admin scopes | Existing assigned-Station scopes | Existing Accounting scopes | Existing POS/Cashier scope | Costing retains existing assigned-Station Daily Reading/Cashier access; Production gets no Refund routes |

The original Order Station is authoritative after employee transfers. The tested routes returned 401 for unauthenticated access, 403 for disallowed roles, 404 for protected foreign records, and 409 for missing required Station or stale authority where established. Payout recovery after gates close uses authorized read-only history; the processing APIs deny the disabled operation.

## Independent MySQL concurrency and integrity

MySQL 8.0.46. The financial probe uses one lock-coordinator connection and separate PHP HTTP worker processes with independent InnoDB connections. Each scenario checks actual blocked workers through performance_schema before releasing the lock. The following outcomes were observed in this run. Cases that allow either serial winner are independently asserted in the probe.

| Case | Actual outcomes | Persisted invariant |
| --- | --- | --- |
| Competing full Refunds; same-key replay; global key collision | 201/409; 200/201; 201/409 | One Refund for the contested balance or identity. |
| Repeated partial Senior residual | 201/409 after initial partial | Total PHP 90.01, including the final residual cent exactly once. |
| Full and Partial Void versus Cash Refund | 200/409 and 200/409 | The Void won. The stale Refund did not settle against revised quantity. Other covered Credit/remitted variants allowed the complementary Refund win. |
| Regular Credit Payment and collected-Credit Credit Payment | 201/409 in each race | One eligible outcome; no stale debt/cash split. Existing payments were retained. |
| Global cross-Station checkout | 201/201 for the debt-only fixture; 201/422 for the collected-Credit fixture | Checkout observed the serialized Credit Limit and Refund reductions. |
| Cash and Cash MISC Refund versus Remittance | 200/409 in both races | Remittance won; the preview based on retained Cash could not silently switch funding. |
| Credit MISC Refund versus Payment | 201/409 | One outcome. No excess receivable reduction or false cash obligation. |
| Cash payout confirmation versus Remittance | 200/409 | Confirmed payout recorded once. An unresolved order could not be remitted. If remittance succeeds after confirmation, the probe requires PHP 80.00. |
| Duplicate payout confirmation | 200/200 for Cash, accounting-funded and discounted cases | Same confirmation returned; no second payout. |
| Identical Refund with restock | 200/201 | One Refund and one linked movement. |
| Restock versus Checkout, Spoilage, Production | 201/201, 201/201, 200/201 | Stock reconciled at +1, +1, and +5 respectively versus each fixture's opening balance. |
| Concurrent first stock row | 201/201 | One Station/Product balance at 4.00 and two distinct movements. |
| Manager transfer while mutation was blocked | 409 for Cash, collected Credit, payout confirmation and restock variants | No unauthorized financial state or stock change. |
| Bearer token revocation while Refund waited | 401 | Zero Refunds for the revoked request. |
| Independent Refund numbers | 201/201 | Distinct numbers from the locked Manila sequence. |
| Accounting-funded payout versus unrelated cash remittance | 200/200 | Separate payout; unrelated remittance stayed PHP 500.00. |
| Report read across Refund, payout and Credit Payment commits | All three independent-connection scenarios passed | Open snapshot retained its original balances; subsequent reads saw each commit. |

The read-only populated audit inspected 30 affected Orders, 31 Refunds, 31 Refund Items, 15 payout records (five confirmed) and six linked restock movements, with zero anomalies. The audit checks eligibility, remaining value, funding and confirmation coherence, foreign relationships, identity uniqueness and movement provenance. Fresh MySQL and SQLite migration paths are exercised by the full suites. An upgrade migration is not applicable to O.6F because this phase changes no schema. No operational data was scanned or repaired.
