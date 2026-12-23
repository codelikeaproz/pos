# Phase 10.29O.7C.1 — Concurrent Duplicate Item Code Error Handling

Accepted by the developer in the Phase O.7D authorization.

O.7C reproduced two authorized requests for the same normalized Item Code. Both passed request validation before either insert committed. MySQL's unique index admitted one Product and one creation audit event. The losing insert raised duplicate-key error 1062 for the Item Code index and returned HTTP 500.

The Product creation endpoint now translates only the Item Code unique violation raised by the Product insert. MySQL must identify the actual items_item_code_unique key. SQLite must identify items.item_code as the unique constraint target. The unchanged unique index remains the final guard. The transaction still rolls back the insert and any associated writes when necessary. Unrelated constraints and errors follow normal exception handling.

Both sequential and racing duplicates use HTTP 422 and the existing item_code field. The response body is:

```json
{"message":"The item code has already been taken.","errors":{"item_code":["The item code has already been taken."]}}
```

Product Management already displays that field error. The Production draft's New Product modal displays the same message through its existing in-dialog alert. Both retain the entered values for correction. No frontend source change or migration was required. Creation permissions, normalization, approval behavior, and financial and operational audit policies are unchanged.

## Verification

The integration tests exercise a real late unique violation after initial validation, compare it with the sequential response, verify recovery with a corrected code, and confirm that an unrelated duplicate primary key remains a server error. The existing rollback suite checks required audit failures. The MySQL harness uses independent requests and observed InnoDB waits, expects 201 and 422, checks the exact validation payload, and counts one committed Product and one matching audit entry.

O.7C remains pending developer acceptance. O.7D is outside this correction.

SQLite passed 338 tests and 4,327 assertions. Pint and Git whitespace checks passed. Graphify refreshed to 4,142 nodes and 10,313 edges.

The isolated MySQL 8.0.46 suite passed 337 tests and 4,322 assertions with one expected SQLite-only skip. All 55 contention scenarios passed. The same-code Product race observed two InnoDB waiters and returned HTTP 201/422. The loser returned the exact field validation payload above. Exactly one Product and one Product creation audit entry committed. The Refund integrity check found zero anomalies.

After syncing with main at "b465e34", the full SQLite suite passed 339 tests and 4,380 assertions. The isolated MySQL and contention counts above were recorded before that sync.
