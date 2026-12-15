import { printFooter, printReportEnd, printReportEndStyles } from './printFooter'
import { printReportHeader, printReportHeaderStyles } from './printReportHeader'

const record = (value: unknown) => value && typeof value === 'object' ? value as Record<string, unknown> : undefined
const isText = (value: unknown): value is string => typeof value === 'string' && value.length > 0 && value.length <= 255
const isDecimal = (value: unknown): value is string => typeof value === 'string' && /^-?\d{1,17}\.\d{2}$/.test(value)
const isDate = (value: unknown): value is string => {
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false
  const date = new Date(`${value}T00:00:00Z`)
  return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value
}
const escape = (value: string) => value.replace(/[&<>]/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[char]!)

export function cashierReportDocument(value: unknown, now = new Date()): string | null {
  const report = record(value)
  const filters = record(report?.filters)
  if (!filters || !isDate(filters.from) || !isDate(filters.to) || filters.from > filters.to
    || typeof filters.stationId !== 'number' || !Number.isSafeInteger(filters.stationId) || filters.stationId < 1
    || !Array.isArray(report?.stations) || !Array.isArray(report.cashiers)) return null
  const station = report.stations.map(record).find((entry) => entry?.id === filters.stationId)
  if (!station || !isText(station.name)) return null

  const sections: string[] = []
  for (const entry of report.cashiers) {
    const group = record(entry)
    const cashier = record(group?.cashier)
    if (!group || !cashier || !isText(cashier.name) || !Array.isArray(group.items)
      || !isDecimal(group.subtotal) || !isDecimal(group.seniorDiscountTotal) || group.seniorDiscountTotal.startsWith('-')
      || !isDecimal(group.total)) return null
    const discountPrefix = group.seniorDiscountTotal === '0.00' ? '' : '−'
    const rows: string[] = []
    for (const value of group.items) {
      const item = record(value)
      if (!item || !isText(item.itemCode) || !isText(item.itemName) || !isText(item.unit)
        || !isDecimal(item.quantity) || !isDecimal(item.unitPrice) || !isDecimal(item.amount)) return null
      rows.push(`<tr><td>${escape(item.itemCode)}</td><td>${escape(item.itemName)}</td><td>${item.quantity} ${escape(item.unit)}</td><td>${item.unitPrice}</td><td>${item.amount}</td></tr>`)
    }
    let adjustmentTotals = ''
    if (group.salesBeforeRefunds !== undefined || group.refundTotal !== undefined || group.refundCount !== undefined) {
      if (typeof group.refundCount !== 'number' || !Number.isSafeInteger(group.refundCount) || group.refundCount < 0
        || !isDecimal(group.salesBeforeRefunds) || !isDecimal(group.refundTotal) || group.refundTotal.startsWith('-')) return null
      const cents = (decimal: string) => BigInt(decimal.replace('.', ''))
      if (cents(group.salesBeforeRefunds) - cents(group.refundTotal) !== cents(group.total)) return null
      const refundPrefix = cents(group.refundTotal) > BigInt(0) ? '−' : ''
      adjustmentTotals = `<tr><th colspan="4" scope="row">Sales Before Refunds</th><td>PHP ${group.salesBeforeRefunds}</td></tr>
        <tr><th colspan="4" scope="row">Refunds (${group.refundCount})</th><td>${refundPrefix}PHP ${group.refundTotal}</td></tr>`
    }
    sections.push(`<section><h2>${escape(cashier.name)}</h2><table><thead><tr><th>Item Code</th><th>Item Name</th><th>Qty with Unit</th><th>Price</th><th>Amount</th></tr></thead>
      <tbody>${rows.join('') || '<tr><td colspan="5">No Product sales.</td></tr>'}</tbody><tfoot>
      <tr><th colspan="4" scope="row">Subtotal</th><td>PHP ${group.subtotal}</td></tr>
      <tr><th colspan="4" scope="row">Senior Discounts</th><td>${discountPrefix}PHP ${group.seniorDiscountTotal}</td></tr>
      ${adjustmentTotals}<tr><th colspan="4" scope="row">Total</th><td>PHP ${group.total}</td></tr></tfoot></table></section>`)
  }
  const businessDate = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Asia/Manila', month: 'short', day: 'numeric', year: 'numeric'
  })
  const formatDate = (date: string) => businessDate.format(new Date(`${date}T00:00:00+08:00`))

  return `<!doctype html><html lang="en"><meta charset="utf-8">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; img-src data:; style-src 'unsafe-inline'">
    <title>Cashier Report</title><style>
      ${printFooter(now)}
      ${printReportHeaderStyles}
      ${printReportEndStyles}
      body { color: #000; background: #fff; font: 10pt/1.35 "Courier New", monospace; margin: 0; overflow-wrap: anywhere; }
      p { margin: 0 0 4pt; }
      h2 { font-size: inherit; margin: 8pt 0 4pt; break-after: avoid; }
      table { width: 100%; border-collapse: collapse; margin: 8pt 0; }
      th, td { text-align: left; vertical-align: top; padding: 3pt; }
      th:nth-last-child(-n+3), td:nth-last-child(-n+3) { text-align: right; }
      td:nth-last-child(-n+2) { white-space: nowrap; }
      thead, tfoot { border-block: 1px solid; } tr { break-inside: avoid; }
      tfoot th { text-align: right; }
      tfoot tr:not(:last-child) th { font-weight: normal; } tfoot tr:last-child { font-weight: bold; }
      thead { display: table-header-group; } tfoot { display: table-row-group; }
    </style>${printReportHeader('CASHIER REPORT', station.name, `${formatDate(filters.from)} to ${formatDate(filters.to)}`)}
    ${sections.join('') || '<p>No cashier activity found for this period.</p>'}
    ${printReportEnd}
    </html>`
}
