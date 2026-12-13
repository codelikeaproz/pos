import { dailyReadingRows, type ReadingTotal } from '../../src/types/dailyReading'

import { printFooter } from './printFooter'

const categories = [
  ['CASH_PRODUCT_SALE', 'Cash / Product Sale'],
  ['CUSTOMER_RECEIVABLE', 'Customer Receivable'],
  ['MISC', 'MISC']
] as const

const timezone = 'Asia/Manila'
const escapeHtml = (value: string) => value.replace(/[&<>]/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[char]!)
const asRecord = (value: unknown) => value && typeof value === 'object' ? value as Record<string, unknown> : undefined
const isName = (value: unknown): value is string => typeof value === 'string' && value.trim().length > 0 && value.length <= 255
const isPositiveId = (value: unknown): boolean => typeof value === 'number' && Number.isSafeInteger(value) && value > 0

function isTotal(value: unknown, signed = false): value is ReadingTotal {
  const row = asRecord(value)
  return !!row && typeof row.transaction_count === 'number' && Number.isSafeInteger(row.transaction_count)
    && row.transaction_count >= 0 && typeof row.amount === 'string'
    && (signed ? /^-?\d{1,17}\.\d{2}$/ : /^\d{1,17}\.\d{2}$/).test(row.amount)
}

function isDate(value: unknown): value is string {
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false
  const day = new Date(`${value}T00:00:00Z`)
  return !Number.isNaN(day.getTime()) && day.toISOString().slice(0, 10) === value
}

const cents = (value: string) => BigInt(value.replace('.', ''))
const displayAmount = (value: string) => {
  const negative = value.startsWith('-')
  const [whole, fraction] = (negative ? value.slice(1) : value).split('.')
  return `${negative ? '-' : ''}${BigInt(whole).toLocaleString('en-PH')}.${fraction}`
}

export function dailyReadingDocument(input: unknown, now = new Date()): string | null {
  const payload = asRecord(input)
  const report = asRecord(payload?.report)
  const station = asRecord(report?.station)
  if (!report || !station || !isPositiveId(station.id) || !isName(station.name)
    || report.timezone !== timezone || !isDate(report.business_date)
    || !Array.isArray(report.categories) || report.categories.length !== categories.length || !isTotal(report.total, true)
    || !isTotal(report.subtotal) || !isTotal(report.senior_discounts)) return null

  const from = report.from === undefined && report.to === undefined ? report.business_date : report.from
  const to = report.from === undefined && report.to === undefined ? report.business_date : report.to
  if (!isDate(from) || !isDate(to) || from !== report.business_date || from > to) return null
  const ordered = categories.map(([key, label]) => {
    const row: unknown = (report.categories as unknown[]).find((value) => asRecord(value)?.key === key)
    const preDiscount = asRecord(row)?.pre_discount_amount
    return isTotal(row) && typeof preDiscount === 'string' && /^\d{1,17}\.\d{2}$/.test(preDiscount)
      && cents(preDiscount) >= cents(row.amount) ? { ...row, key, label, pre_discount_amount: preDiscount } : null
  })
  if (ordered.some((row) => row === null)) return null
  const rows = ordered.filter((row) => row !== null)
  const refunds = report.refunds
  if (refunds !== undefined && !isTotal(refunds)) return null
  const refundCents = refunds ? cents(refunds.amount) : BigInt(0)
  if (rows.reduce((sum, row) => sum + BigInt(row.transaction_count), BigInt(0)) !== BigInt(report.total.transaction_count)
    || rows.reduce((sum, row) => sum + cents(row.amount), BigInt(0)) - refundCents !== cents(report.total.amount)
    || rows.reduce((sum, row) => sum + cents(row.pre_discount_amount), BigInt(0)) !== cents(report.subtotal.amount)
    || report.subtotal.transaction_count !== report.total.transaction_count
    || report.senior_discounts.transaction_count > report.total.transaction_count
    || cents(report.subtotal.amount) - cents(report.senior_discounts.amount) - refundCents !== cents(report.total.amount)) return null
  const displayRows = dailyReadingRows({ categories: rows, subtotal: report.subtotal, senior_discounts: report.senior_discounts, refunds, total: report.total })

  const formatter = new Intl.DateTimeFormat('en-PH', { timeZone: timezone, dateStyle: 'medium' })
  const formatDate = (date: string) => formatter.format(new Date(`${date}T00:00:00+08:00`))
  const dateLabel = `${formatDate(from)} – ${formatDate(to)}`
  const rowHtml = ({ label, transaction_count, amount }: ReadingTotal & { label: string }) =>
    `<tr><th scope="row">${escapeHtml(label)}</th><td>${transaction_count}</td><td>${displayAmount(amount)}</td></tr>`

  return `<!doctype html>
<html lang="en"><meta charset="utf-8">
<meta http-equiv="Content-Security-Policy" content="default-src 'none'; style-src 'unsafe-inline'">
<title>Daily Reading</title>
<style>
  ${printFooter(now)}
  body { color: #000; background: #fff; font: 10pt/1.35 "Courier New", monospace; margin: 0; }
  header { text-align: center; } h1 { font-size: 13pt; } p, h1 { margin: 0 0 4pt; }
  p { overflow-wrap: anywhere; } table { width: 100%; border-collapse: collapse; margin: 8pt 0; }
  th, td { padding: 3pt; text-align: right; white-space: nowrap; }
  thead { display: table-header-group; } tfoot { display: table-row-group; }
  th:first-child { text-align: left; white-space: normal; } tbody th { font-weight: normal; }
  thead, tfoot { border-block: 1px solid; } tr { break-inside: avoid; }
</style>
<header><strong>CENTRAL MINDANAO UNIVERSITY</strong><p>UNIVERSITY HOMESTAY</p><p>Musuan, Maramag, Bukidnon</p><h1>DAILY READING</h1></header>
<p>Station: ${escapeHtml(station.name)}</p><p>Business Period: ${dateLabel}</p>
<table><thead><tr><th>Particulars</th><th>Count</th><th>Amount</th></tr></thead>
<tbody>${displayRows.slice(0, -1).map(rowHtml).join('')}</tbody><tfoot>${displayRows.slice(-1).map(rowHtml).join('')}</tfoot></table>
<p>Currency: PHP</p><p>END OF DAILY READING</p>
</html>`
}
