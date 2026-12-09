import assert from 'node:assert/strict'
import test from 'node:test'
import { dailyReadingDocument } from '../electron/ipc/dailyReadingDocument.ts'

const fixture = () => ({
  printedBy: 'Costing User',
  report: {
    business_date: '2026-12-04',
    timezone: 'Asia/Manila',
    station: { id: 1, name: 'Main Gate' },
    categories: [
      { key: 'CASH_PRODUCT_SALE', transaction_count: 166, amount: '10359.00' },
      { key: 'CUSTOMER_RECEIVABLE', transaction_count: 20, amount: '5350.00' },
      { key: 'MISC', transaction_count: 2, amount: '630.00' }
    ],
    total: { transaction_count: 188, amount: '16339.00' }
  }
})

test('renders the supplied report snapshot with independent Manila print time', () => {
  const html = dailyReadingDocument(fixture(), new Date('2026-12-09T01:30:00Z'))
  for (const value of ['CENTRAL MINDANAO UNIVERSITY', 'University HomeStay', 'DAILY READING', 'Main Gate', 'Business Period: Dec 4, 2026 – Dec 4, 2026',
    'Cash / Product Sale', 'Customer Receivable', 'MISC', 'TOTAL', '166', '10,359.00', '5,350.00', '630.00',
    '188', '16,339.00', 'Costing User', 'Dec 9, 2026', '9:30', 'Currency: PHP']) {
    assert.ok(html?.includes(value), value)
  }
})

test('escapes station and operator names and uses fixed report labels', () => {
  const payload = fixture()
  payload.report.station.name = '<script>bad()</script>'
  payload.printedBy = 'A & <B>'
  payload.report.total.label = '<img src=x onerror=bad()>'
  const html = dailyReadingDocument(payload)
  assert.ok(html?.includes('&lt;script&gt;bad()&lt;/script&gt;'))
  assert.ok(html?.includes('A &amp; &lt;B&gt;'))
  assert.doesNotMatch(html, /<script|<img/)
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
    (p) => { p.printedBy = '   ' }
  ]) {
    const payload = fixture()
    mutate(payload)
    assert.equal(dailyReadingDocument(payload), null)
  }
})

test('preserves zero activity and large exact decimal amounts', () => {
  const payload = fixture()
  for (const row of [...payload.report.categories, payload.report.total]) {
    row.amount = '0.00'
    row.transaction_count = 0
  }
  assert.equal(dailyReadingDocument(payload)?.match(/>0\.00</g)?.length, 4)
  payload.report.categories[0].amount = '99999999999999999.99'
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
