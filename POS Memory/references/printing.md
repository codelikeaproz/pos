# Printing and Hardware Context

Managers can print Daily Reading for their assigned Station and continue to print the Station Cashier Report. Daily Reading uses the displayed report response for the authenticated operator’s authorized Station. The print action is disabled while a different report is loading.

Cashier Report uses the typed `cashierReport:print` bridge and the shared Windows print dialog. Its 10 pt Courier New body, 13 pt title, centered university heading and table rules follow Daily Reading. The grouped item tables and print timestamp remain part of the Cashier Report. The monochrome output carries the displayed Station, Manila date range, Cashier groups, historical regular and MISC item values, and each group's Subtotal, Senior Discounts, and Total. The renderer passes the displayed response through without recalculation. F11 hides the print action for Cashier accounts.

Daily Reading has a separate typed preload method, `printDailyReading`. It shares the sandboxed print window lifecycle with receipts and uses its own monochrome table, PHP currency label, and driver-default paper size. The operator selects a printer in the Windows dialog. Success means the job was sent to the printer. Physical Epson LX-310 output, paper fit, and driver behavior remain unverified for this report.

## Read

- Printing sections in [[Architecture]], [[Rules]], and [[HandOff]]
- `../../frontend/electron/ipc/printing.ts` and its preload/channel callers
- Receipt preview and historical Order detail source

## Stable invariants

- Electron Main owns printer access through narrow preload IPC; the renderer does not access printer hardware directly.
- EPSON LX-310 is the current physical test device, not a required printer model.
- Physical output currently uses an approximately 32-column narrow profile and historical completed Order snapshots.
- Sale receipts use persisted fixed Non-VAT snapshots and show Senior identity/void status when applicable.
- PDFx is removed. Raw ESC/P, silent printing, saved printer choice, and further hardware-specific control remain deferred unless physical validation requires a new phase.
- Receipt preview and physical output lead with the sale O.R Number (`OR#YYYYMMDD######`) and retain the dash-free internal Order Number as secondary metadata.
- MISC Orders use the same O.R format and item lines as normal checkout, but the receipt title is `MISC Receipt`, Reference and Payer are printed, and Description appears when supplied, and the grand-total label is `Miscellaneous`.

## Credit Monitoring report

Credit Monitoring supports Legal Landscape printing of filtered rows and uses 10 pt Courier New body text to match Daily Reading. The four-line heading remains 11 pt regular and the Manila timestamp uses 8 pt italic. The ten-column report uses the Order’s recorded Station in place of Order No. Electron fetches authorized data from Laravel. The print footer uses Manila time and page numbers. See [[phases/10.29O.5-credit-monitoring-print/CONTEXT|Phase 10.29O.5]].

## Phase 10.29O.6

Daily Reading presents pre-discount amounts after applicable voids, Subtotal, the count and amount of stored Senior Discounts, and the unchanged net TOTAL. Daily Reading, Cashier Report, Credit Monitoring and POS receipts share a Manila timestamp and actual page numbering in Courier New. See [[phases/10.29O.6-stakeholder-feedback-print-standardization/CONTEXT|Phase 10.29O.6]].
