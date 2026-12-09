import type { CreditMonitoringPrintData, CreditMonitoringPrintRow } from '../../src/types/creditMonitoring'

const isDecimal = (value: unknown): value is string => typeof value === 'string' && /^\d+\.\d{2}$/.test(value)
const escape = (value: string) => value.replace(/[&<>]/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[character]!)
const manilaDateTime = new Intl.DateTimeFormat('en-PH', {
  timeZone: 'Asia/Manila', dateStyle: 'medium', timeStyle: 'short'
})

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
    && typeof row.status === 'string' && ['UNPAID', 'PARTIALLY_PAID', 'PAID', 'VOIDED'].includes(row.status)
}

export function creditMonitoringDocument(value: unknown, printedAt = new Date()): string | null {
  if (!value || typeof value !== 'object') return null
  const report = value as Partial<CreditMonitoringPrintData>
  if (!Array.isArray(report.rows) || !report.rows.every(isPrintRow) || !isDecimal(report.totalOutstanding)) return null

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
      @page {
        size: legal landscape;
        margin: 12mm 10mm 16mm;
        @bottom-left { content: "Date and Time Printed: ${manilaDateTime.format(printedAt)}"; font: italic 8pt "Courier New", monospace; }
        @bottom-right { content: "Page " counter(page) " of " counter(pages); font: 8pt "Courier New", monospace; }
      }
      body { margin: 0; color: #000; background: #fff; font: 10pt/1.35 "Courier New", monospace; }
      header { text-align: center; font: 400 11pt/1.45 "Courier New", monospace; margin-bottom: 12pt; break-after: avoid; }
      header p { margin: 0; }
      header p:last-child { margin-top: 9pt; }
      table { width: 100%; border-collapse: collapse; table-layout: fixed; }
      thead { display: table-header-group; }
      tr { break-inside: avoid; }
      th, td { border-bottom: 1px solid #999; text-align: left; vertical-align: top; padding: 4pt 3pt; overflow-wrap: anywhere; }
      th:nth-child(1) { width: 13%; } th:nth-child(2) { width: 11%; } th:nth-child(3) { width: 5%; }
      th:nth-child(4) { width: 13%; } th:nth-child(5) { width: 15%; } th:nth-child(8) { width: 10%; } th:nth-child(9) { width: 4%; }
      th:nth-child(n+6):nth-child(-n+9), td:nth-child(n+6):nth-child(-n+9) { text-align: right; }
      .total { margin-top: 8pt; text-align: right; break-inside: avoid; }
    </style><header><p>CENTRAL MINDANAO UNIVERSITY</p><p>UNIVERSITY HOMESTAY</p>
    <p>Musuan, Maramag, Bukidnon</p><p>CREDIT MONITORING REPORT</p></header>
    <table><thead><tr>${headers.map((header) => `<th scope="col">${header}</th>`).join('')}</tr></thead>
    <tbody>${rows || '<tr><td colspan="10">No Credit transactions found.</td></tr>'}</tbody></table>
    <p class="total">Total Outstanding: ₱${report.totalOutstanding}</p></html>`
}
