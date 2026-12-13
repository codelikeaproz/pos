import { creditReconciliationLabels, creditSummaryRows, type CreditMonitoringPrintData, type CreditMonitoringPrintRow } from '../../src/types/creditMonitoring'

import { printFooter } from './printFooter'

const isDecimal = (value: unknown): value is string => typeof value === 'string' && /^\d+\.\d{2}$/.test(value)
const money = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' })
const escape = (value: string) => value.replace(/[&<>]/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[character]!)
const manilaDateTime = new Intl.DateTimeFormat('en-PH', {
  timeZone: 'Asia/Manila', dateStyle: 'medium', timeStyle: 'short'
})

const businessDate = new Intl.DateTimeFormat('en-US', {
  timeZone: 'Asia/Manila', month: 'short', day: 'numeric', year: 'numeric'
})

function isDateFilter(value: unknown): value is string | null {
  if (value === null) return true
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false
  const date = new Date(`${value}T00:00:00Z`)
  return Number.isFinite(date.getTime()) && date.toISOString().slice(0, 10) === value
}

function formatPeriod(from: string | null, to: string | null): string {
  const format = (date: string) => businessDate.format(new Date(`${date}T00:00:00+08:00`))
  if (from && to) return from === to ? format(from) : `${format(from)} to ${format(to)}`
  if (from) return `From ${format(from)}`
  if (to) return `Through ${format(to)}`
  return 'All dates'
}

function isPrintRow(value: unknown): value is CreditMonitoringPrintRow {
  if (!value || typeof value !== 'object') return false
  const row = value as Record<string, unknown>
  return (row.orNumber === null || typeof row.orNumber === 'string')
    && typeof row.stationName === 'string' && row.stationName.trim() !== ''
    && (row.transactionType === 'SALE' || row.transactionType === 'MISC')
    && typeof row.orderedAt === 'string' && Number.isFinite(Date.parse(row.orderedAt))
    && (row.customerName === null || typeof row.customerName === 'string')
    && isDecimal(row.totalAmount) && isDecimal(row.totalPaid) && isDecimal(row.outstandingBalance)
    && typeof row.ageDays === 'number' && Number.isSafeInteger(row.ageDays) && row.ageDays >= 0
    && typeof row.status === 'string' && ['UNPAID', 'PARTIALLY_PAID', 'PAID', 'VOIDED', 'REFUNDED'].includes(row.status)
}

export function creditMonitoringDocument(value: unknown, printedAt = new Date()): string | null {
  if (!value || typeof value !== 'object') return null
  const report = value as Partial<CreditMonitoringPrintData>
  if (!Array.isArray(report.rows) || !report.rows.every(isPrintRow) || !isDecimal(report.totalOutstanding)
    || typeof report.stationName !== 'string' || !report.stationName.trim()
    || !isDateFilter(report.fromDate) || !isDateFilter(report.toDate)) return null

  const reconciliation = report.reconciliation
  const entries = Object.entries(creditReconciliationLabels)
  if (reconciliation !== undefined && (!reconciliation || entries.some(([key]) =>
    !isDecimal(reconciliation[key as keyof typeof reconciliation])))) return null
  const summary = reconciliation ? creditSummaryRows(reconciliation) : null
  const summaryHtml = (rows: {label: string; amount: string}[]) =>
    rows.map(({ label, amount }) => `<p>${label}: ${money.format(Number(amount))}</p>`).join('')
  const reconciliationHtml = summary
    ? summaryHtml(summary.primary) + (summary.historical.length
      ? '<p><strong>Historical Refund Reconciliation</strong></p>' + summaryHtml(summary.historical) : '')
    : ''
  const headers = ['O.R Number', 'Station', 'Type', 'Date', 'Customer', 'Credit Amount', 'Total Paid', 'Outstanding', 'Age', 'Status']
  const rows = report.rows.map((row) => {
    const cells = [
      escape(row.orNumber ?? '—'), escape(row.stationName), row.transactionType === 'MISC' ? 'MISC' : 'Sale',
      escape(manilaDateTime.format(new Date(row.orderedAt))), escape(row.customerName ?? '—'),
      `₱${row.totalAmount}`, `₱${row.totalPaid}`, `₱${row.outstandingBalance}`, row.ageDays, row.status.replace('_', ' ')
    ]
    return `<tr>${cells.map((cell) => `<td>${cell}</td>`).join('')}</tr>`
  }).join('')

  return `<!doctype html><html lang="en"><meta charset="utf-8">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'">
    <title>Credit Monitoring Report</title><style>
      ${printFooter(printedAt, 'a4-landscape')}
      body { margin: 0; color: #000; background: #fff; font: 10pt/1.35 "Courier New", monospace; }
      header { text-align: center; font: 400 11pt/1.45 "Courier New", monospace; margin-bottom: 12pt; break-after: avoid; }
      header p { margin: 0; }
      header p:last-child { margin-top: 9pt; }
      .report-context { margin: 0 0 8pt; overflow-wrap: anywhere; break-after: avoid; }
      .report-context p { margin: 0 0 3pt; }
      table { width: 100%; border-collapse: collapse; table-layout: fixed; }
      thead { display: table-header-group; }
      tr { break-inside: avoid; }
      th, td { border-bottom: 1px solid #999; text-align: left; vertical-align: top; padding: 4pt 3pt; overflow-wrap: anywhere; }
      th:nth-child(1) { width: 13%; } th:nth-child(2) { width: 11%; } th:nth-child(3) { width: 5%; }
      th:nth-child(4) { width: 13%; } th:nth-child(5) { width: 15%; } th:nth-child(8) { width: 10%; } th:nth-child(9) { width: 4%; }
      th:nth-child(n+6):nth-child(-n+9), td:nth-child(n+6):nth-child(-n+9) { text-align: right; }
      .total { margin-top: 8pt; text-align: right; break-inside: avoid; }
    </style><header><p><strong>CENTRAL MINDANAO UNIVERSITY</strong></p><p>UNIVERSITY HOMESTAY</p>
    <p>Musuan, Maramag, Bukidnon</p><p><strong>CREDIT MONITORING REPORT</strong></p></header>
    <div class="report-context"><p>Station: ${escape(report.stationName)}</p>
    <p>Business Period: ${formatPeriod(report.fromDate, report.toDate)}</p></div>
    <table><thead><tr>${headers.map((header) => `<th scope="col">${header}</th>`).join('')}</tr></thead>
    <tbody>${rows || '<tr><td colspan="10">No Credit transactions found.</td></tr>'}</tbody></table>
    <div class="total">${reconciliationHtml || `<p>Total Outstanding: ₱${report.totalOutstanding}</p>`}</div></html>`
}
