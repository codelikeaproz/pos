# Phase 10.29J — Daily Reading Printing

## Status and scope

Implemented in the working tree. Printing is available to Admin and Costing when the displayed Daily Reading matches the current Station and date. It prints that response, including zero activity. Refresh is explicit. Reprinting after a refresh can reflect later voids.

## IPC and printer selection

`printDailyReading({ report, printedBy })` maps to the fixed `dailyReading:print` channel. The operator name comes from the signed-in account. Main validates the date, Station, three category keys, counts, amounts, and total consistency before creating escaped monochrome HTML. Main supplies the Manila print timestamp. It uses a sandboxed, hidden window with no remote resources, followed by the visible Windows print dialog and driver-default page size.

No printer discovered returns an actionable message. The dialog can be cancelled. A successful callback reports submission to the printer. The renderer and IPC prevent overlapping requests and allow later reprints. The print window is destroyed after completion or failure.

## Data and regression boundaries

Printing does not call a backend retrieval or mutation endpoint, recalculate report amounts, or open the cash drawer. The existing receipt IPC and narrow receipt document retain their behavior.

## Known gaps and next

Manual Admin and Costing Electron checks, OS dialog behavior, and physical Epson LX-310 output including paper fit and feed remain pending. Next is Phase 10.29K — Accounting Station-scope reconciliation.

## Verification

Seven Node tests passed for document rendering and mocked Electron IPC, including narrow POS receipt dispatch. Run them with `node --experimental-strip-types --test tests/daily-reading-print.test.mjs tests/printing-ipc.test.mjs` from the frontend directory. TypeScript and the Electron production build passed. Focused Laravel tests passed on SQLite and isolated MySQL with 5 tests and 70 assertions on each engine. The full Feature suite passed with 238 tests and 1,982 assertions. Pint passed. The Windows printer registry lists an EPSON LX-310 ESC/P queue. No physical job was dispatched.
