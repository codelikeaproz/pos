# Credit Payments Context

[[phases/10.29O.6G.4-cash-only-refund-reporting-reconciliation/CONTEXT|Phase 10.29O.6G.4]] shows the three filtered Credit Monitoring totals in the app and print. Actual historical debt reductions and payouts appear in a conditional reconciliation section.

O.6G.2 ends new Credit Refund posting. Previously recorded receivable reductions and confirmed historical Credit payouts remain part of the authorized balance and collections calculations. See [[phases/10.29O.6G.2-cash-only-refund-backend/CONTEXT|Phase 10.29O.6G.2]].

Admin, Accounting, and Manager use the same partial and full payment operation for regular Credit and Credit MISC. Accounting and Manager are scoped to the original Order’s recorded Station, including inactive Customers with eligible debt. The payment stores the authenticated processor. Posting locks the Customer before the Order to coordinate with global credit checkout. If a payment response is uncertain, the dialog requires refreshing payment history before another submission.

Each immutable Credit Payment belongs to one Credit Order and its recording User. Payment Numbers use `PAYYYYYMMDD######`. Payment date/time entered in the desktop client is Manila time, stored as UTC, and displayed as Manila time. The server locks the Order, recalculates total paid and outstanding, and rejects zero, negative, over-precision, or overpayment values. Status is derived: zero paid is UNPAID; positive paid below the Order total is PARTIALLY_PAID; total paid at least the Order total is PAID. Payments do not touch inventory, tax, Price, or Sales Report revenue. Paid records remain viewable through read-only payment history.

## Credit Monitoring report

Credit Monitoring supports Legal Landscape printing of filtered rows. The ten-column report and the on-screen table both use the Order’s recorded Station in place of Order No. Electron fetches authorized data from Laravel. The print footer uses Manila time and page numbers. See [[phases/10.29O.5-credit-monitoring-print/CONTEXT|Phase 10.29O.5]].
