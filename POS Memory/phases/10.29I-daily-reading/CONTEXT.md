# Phase 10.29I — Daily Reading

## Scope and sales authority

Daily Reading is a separate live Station/day report for Admin and Costing. It uses stored Order Station and UTC timestamp bounded by Manila midnight, inclusive start and exclusive end. It reuses the current net-order SQL expression and aggregates one row per Order into mutually exclusive Cash Product Sale, Customer Receivable, and MISC groups. See [[references/daily-reading]] for discount, void, repayment, remittance, and historical snapshot rules.

## API and query

`GET /api/daily-reading?date=YYYY-MM-DD&station_id=...` requires an explicit Station only for Admin. Costing uses its assigned Station. Admin Station choices are served by `GET /api/daily-reading/stations`. The aggregation uses the existing Station foreign key/index, filters by original ordered timestamp, and groups in a single statement. Results include counts and two-decimal amount strings. No schema change or write locks.

## Frontend

`/daily-reading` appears under Reports for Admin and Costing. The page defaults to Manila today, allows past dates, shows all three categories even at zero activity, and has Refresh, loading, and error states. Admin selects a Station. Costing sees a read-only Station. Filter changes cancel obsolete requests.

## Known gaps and next phase

Manual Electron walkthrough pending. The existing Accounting Dashboard still reads global financial data. Accounting Station reconciliation remains Phase 10.29K. Next is Phase 10.29J — Daily Reading Printing.

## Verification

Focused Daily Reading tests passed on SQLite and isolated MySQL 8.0.46 with 5 tests and 70 assertions on each engine. The disposable test schema was removed. The configured development Order audit returned no rows. The full Laravel Feature suite passed with 238 tests and 1,982 assertions. Pint, frontend TypeScript, and the Electron production build passed. The reconciliation fixture matched Sales Report totals while Daily Reading excluded the fully voided order from its count.
