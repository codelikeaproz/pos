import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildSync } from 'esbuild'

const logo = 'data:image/png;base64,' + readFileSync(new URL('../public/cmulogo.png', import.meta.url)).toString('base64')
const source = buildSync({
  entryPoints: [fileURLToPath(new URL('../electron/ipc/dailyReadingDocument.ts', import.meta.url))],
  bundle: true, format: 'esm', write: false, define: { CMU_REPORT_LOGO: JSON.stringify(logo) }
}).outputFiles[0].text
const { dailyReadingDocument } = await import(`data:text/javascript,${encodeURIComponent(source)}`)

const fixture = () => ({
  report: {
    business_date: '2026-12-04',
    timezone: 'Asia/Manila',
    station: { id: 1, name: 'Main Gate' },
    categories: [
      { key: 'CASH_PRODUCT_SALE', transaction_count: 166, amount: '10359.00', pre_discount_amount: '10359.00' },
      { key: 'CUSTOMER_RECEIVABLE', transaction_count: 20, amount: '5350.00', pre_discount_amount: '5350.00' },
      { key: 'MISC', transaction_count: 2, amount: '630.00', pre_discount_amount: '630.00' }
    ],
    subtotal: { transaction_count: 188, amount: '16339.00' },
    senior_discounts: { transaction_count: 0, amount: '0.00' },
    total: { transaction_count: 188, amount: '16339.00' }
  }
})

test('renders the supplied report snapshot with independent Manila print time', () => {
  const html = dailyReadingDocument(fixture(), new Date('2026-12-09T01:30:00Z'))
  assert.ok(html.includes(`class="report-header__logo" src="${logo}"`))
  assert.match(html, /<div>Republic of the Philippines<\/div>\s*<div><strong>CENTRAL MINDANAO UNIVERSITY<\/strong><\/div>\s*<div>Musuan, Maramag, Bukidnon<\/div>/)
  assert.match(html, /\.report-header__identity[^}]+font: 400 12pt\/1\.2 Arial, sans-serif[^}]+margin-bottom: 1\.5px/)
  assert.match(html, /\.report-header__logo[^}]+width: 28mm/)
  assert.match(html, /\.report-header > hr[^}]+border-top: 1px solid #777[^}]+transform: scaleY\(0\.5\)/)
  assert.match(html, /<hr>\s*<p>TIN: 621-400-00<\/p>\s*<h1>DAILY READING<\/h1>/)
  assert.match(html, /\.report-end hr[^}]+border-top: 1pt dashed/)
  assert.match(html, /<\/tfoot><\/table>\s*<p>Currency: PHP<\/p>\s*<div class="report-end"><hr><em>Nothing Follows<\/em><\/div>\s*<\/html>$/)
  for (const value of ['Main Gate', 'Business Period: Dec 4, 2026 – Dec 4, 2026',
    'Cash / Product Sale', 'Customer Receivable', 'MISC', 'TOTAL', '166', '10,359.00', '5,350.00', '630.00',
    '188', '16,339.00', 'Subtotal', 'Senior Discounts', 'Date and Time Printed: December 9, 2026 – 9:30 AM', 'Currency: PHP']) {
    assert.ok(html?.includes(value), value)
  }
})

test('escapes station names and uses fixed report labels', () => {
  const payload = fixture()
  payload.report.station.name = '<script>bad()</script>'
  payload.report.total.label = '<img src=x onerror=bad()>'
  const html = dailyReadingDocument(payload)
  assert.ok(html?.includes('&lt;script&gt;bad()&lt;/script&gt;'))
  assert.equal(/<script|<[^>]+\sonerror=/.test(html), false)
  assert.equal(html.match(/<img\b/g)?.length, 1)
})

test('rejects invalid payloads before a document is generated', () => {
  for (const mutate of [
    (p) => { delete p.report.station },
    (p) => { p.report.business_date = '2026-02-30' },
    (p) => { p.report.categories.pop() },
    (p) => { p.report.categories[0].transaction_count = -1 },
    (p) => { p.report.categories[0].amount = '1.999' },
    (p) => { p.report.categories[0].key = 'MISC' },
    (p) => { p.report.total.amount = '99.99' },
    (p) => { delete p.report.total.transaction_count },
    (p) => { p.report.senior_discounts.transaction_count = 189 },
    (p) => { p.report.subtotal.amount = '0.00' }
  ]) {
    const payload = fixture()
    mutate(payload)
    assert.equal(dailyReadingDocument(payload), null)
  }
})

test('preserves zero activity and large exact decimal amounts', () => {
  const payload = fixture()
  for (const row of [...payload.report.categories, payload.report.total, payload.report.subtotal]) {
    row.amount = '0.00'
    if ('pre_discount_amount' in row) row.pre_discount_amount = '0.00'
    row.transaction_count = 0
  }
  assert.equal(dailyReadingDocument(payload)?.match(/>0\.00</g)?.length, 6)
  payload.report.categories[0].amount = '99999999999999999.99'
  payload.report.categories[0].pre_discount_amount = '99999999999999999.99'
  payload.report.subtotal.amount = '99999999999999999.99'
  payload.report.total.amount = '99999999999999999.99'
  assert.ok(dailyReadingDocument(payload)?.includes('99,999,999,999,999,999.99'))
})

test('prints both dates for a range and rejects a reversed period', () => {
  const payload = fixture()
  payload.report.from = '2026-12-04'
  payload.report.to = '2026-12-09'
  assert.match(dailyReadingDocument(payload), /Business Period: Dec 4, 2026 – Dec 9, 2026/)
  payload.report.to = '2026-12-03'
  assert.equal(dailyReadingDocument(payload), null)
})

test('prints pre-discount categories and deducts the stored discount once', () => {
  const payload = fixture()
  for (const [index, amount] of ['10659.00', '5420.00', '645.00'].entries()) {
    payload.report.categories[index].pre_discount_amount = amount
  }
  payload.report.subtotal.amount = '16724.00'
  payload.report.senior_discounts = { transaction_count: 12, amount: '385.00' }
  const html = dailyReadingDocument(payload)
  assert.match(html, /Subtotal<\/th><td>188<\/td><td>16,724.00/)
  assert.match(html, /Senior Discounts<\/th><td>12<\/td><td>-385.00/)
  assert.match(html, /TOTAL<\/th><td>188<\/td><td>16,339.00/)
  assert.doesNotMatch(html, /Printed by:/)
  payload.report.categories[0].pre_discount_amount = '10359.01'
  payload.report.categories[1].pre_discount_amount = '5350.00'
  payload.report.categories[2].pre_discount_amount = '630.00'
  payload.report.subtotal.amount = '16339.01'
  payload.report.senior_discounts = { transaction_count: 1, amount: '0.01' }
  assert.match(dailyReadingDocument(payload), /Senior Discounts<\/th><td>1<\/td><td>-0.01/)

})
test('prints a Refund-only Manila period with zero sales and a negative economic total', () => {
  const payload = fixture()
  for (const row of [...payload.report.categories, payload.report.subtotal]) {
    row.amount = '0.00'
    if ('pre_discount_amount' in row) row.pre_discount_amount = '0.00'
    row.transaction_count = 0
  }
  payload.report.refunds = { transaction_count: 1, amount: '250.00' }
  payload.report.total = { transaction_count: 0, amount: '-250.00' }
  const html = dailyReadingDocument(payload)
  assert.match(html, /Refunds<\/th><td>1<\/td><td>-250\.00/)
  assert.match(html, /TOTAL<\/th><td>0<\/td><td>-250\.00/)
  payload.report.total.amount = '0.00'
  assert.equal(dailyReadingDocument(payload), null)
})
