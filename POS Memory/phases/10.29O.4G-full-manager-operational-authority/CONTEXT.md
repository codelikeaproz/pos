# Phase 10.29O.4G — Full Manager Operational Authority

## Approved behavior

Managers can perform the supported Cashier, Accounting, Production and Costing operations under their own account. Operational and financial records remain scoped to the assigned Station. Global Product and Customer master operations are explicitly authorized. Managers may directly create approved Products in Product Management, create pending Products in Production, approve eligible local requests including their own, and edit or change the active status of global Products. Station Price remains separate.

Managers can continue another employee’s local draft and confirm their own eligible submission. Continue Draft saves the takeover actor and timestamp on the first successful Manager edit or submission, and keeps the original recorder. Submission records the actual submitter. Draft edits use the draft revision and row lock. Confirmation keeps existing validation for approved active Products, compatible units, exactly one active positive Station Price, and notes for quantity variances. Only confirmed quantities post to stock.

Managers can set a shared Customer Credit Limit and use existing activation controls. Customer Management displays Station outstanding, while POS uses global credit capacity. Submission notices reach active local Costing users and Managers. Confirmation and variance notices reach the original recorder and active local Managers with recipient deduplication.

Admin-only system operations and protected accounts remain governed by the existing role boundary. Six roles, sixteen Manager modules and eight Manager Dashboard cards are retained. BIR Phase 10.30 remains on hold.

## Database strategy

The takeover actor and timestamp, submitter and draft revision are defined in the original item_deliveries create migration for clean development installs.

## Verification

The full SQLite and disposable MariaDB 10.4.32 suites each passed 276 tests and 2,936 assertions. The single-Manager fixture exercised Product request, self-approval, Product edit, Price creation, own Production submission and confirmation, inventory, Customer creation with an explicit Credit Limit, Cash and Credit checkout, settlement, and scoped reports. TypeScript, Electron build, 15 frontend/Electron tests, and the Git whitespace check passed. Graphify refreshed to 3,186 nodes, 7,719 edges and 171 communities.

### Actual MariaDB concurrency

The disposable MariaDB probe reran 19 existing scenarios and exercised seven new cases with blocked independent connections. It checked the final persisted outcomes after releasing each lock.

| Scenario | HTTP results | Persisted outcome |
| --- | --- | --- |
| Product self-approval vs peer approval | 409 / 200 | One approval with the winning actor. |
| Production self-confirmation vs peer confirmation | 409 / 200 | One finalization and one two-unit stock increase. |
| Manager takeover vs employee edit | 200 / 409 | Draft revision advanced once. The original recorder and Manager takeover actor were preserved. |
| Manager takeover vs employee submission | 200 / 409 | The Manager’s edit won. The record remained a draft. |
| Credit Limit reduction vs checkout | 200 / 422 | The new ₱1.00 limit applied. No Credit order was created. |
| Credit Limit edit vs repayment | 200 / 201 | The limit became ₱2.00 and the ₱10.00 payment posted once. |
| Manager transfer during Credit Limit edit | 409 | The global limit stayed ₱2.00. |

### Native Electron and acceptance

A partial isolated Electron run reached Product Management, created a Product, approved a peer request, and created and activated a Station Price. The walkthrough stopped on a test-script selector error. The corrected rerun was blocked by an automatic approval review usage limit. The remaining O.4G native workflows have backend and automated frontend evidence and await desktop verification. Full employee substitution has passed the single-Manager backend workflow. Formal phase sign-off remains open pending the native walkthrough. Operational deployment readiness requires physical printing, backup restoration, a legacy upgrade rehearsal and stakeholder rollout checks.

### Draft revision follow-up

Product selection and quantity changes stay local until Save Draft. The saved response includes the current revision, which Submit Production checks before freezing the quantities. If a newer draft was saved after the reviewed revision, the dialog loads the current quantities for a fresh review. It never submits them automatically.


### Production draft usability and development reset

The live development database showed the draft warning because its original schema lacked the revision column. The existing attribution fields were first applied locally, then consolidated into the original item_deliveries migration. The requested clean rebuild and seed completed on electron_pos with 22 migrations, six seeded users and all four attribution fields.

An unfinished draft can be removed after confirmation. Clearing all product selections leaves a saved draft intact and prevents an empty save. The Remove Draft action uses red text and an outline. The confirmation dialog uses the solid red destructive action.

An isolated native Electron walkthrough verified saving quantity 20, unchecking and rechecking the product, saving quantity 10, submitting 10, blocking an empty save and removing an unfinished draft. The full SQLite suite passed with 278 tests and 2,960 assertions before the migration consolidation. The clean seed verified the consolidated schema on local MariaDB.
