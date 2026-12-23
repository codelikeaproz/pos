import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import { runInNewContext } from 'node:vm'
import { fileURLToPath } from 'node:url'
import { buildSync } from 'esbuild'

const logo = 'data:image/png;base64,' + readFileSync(new URL('../public/cmulogo.png', import.meta.url)).toString('base64')
const source = buildSync({
  entryPoints: [fileURLToPath(new URL('../electron/ipc/printing.ts', import.meta.url))],
  bundle: true,
  platform: 'node',
  external: ['electron'],
  define: { CMU_REPORT_LOGO: JSON.stringify(logo) },
  write: false
}).outputFiles[0].text

function harness({ printers = ['Test printer'], reason = '', loadFails = false, fetch } = {}) {
  const handlers = new Map()
  const listeners = new Map()
  const windows = []
  class BrowserWindow {
    constructor(options) {
      this.options = options
      windows.push(this)
    }
    async loadURL(url) {
      if (loadFails) throw new Error('Render failure')
      this.html = decodeURIComponent(url.split(',')[1])
    }
    webContents = {
      print: (options, callback) => {
        this.printOptions = options
        callback(!reason, reason)
      }
    }
    isDestroyed() { return this.destroyed === true }
    destroy() { this.destroyed = true }
  }
  const module = { exports: {} }
  runInNewContext(source, {
    module, fetch, URL, AbortSignal, AbortController,
    require: () => ({ BrowserWindow, ipcMain: { handle: (channel, handler) => handlers.set(channel, handler), on: (channel, listener) => listeners.set(channel, listener) } })
  })
  module.exports.registerPrintingIpc('http://pos.test')
  return { handlers, listeners, windows, event: { sender: { id: 1, getPrintersAsync: async () => printers } } }
}

const payload = {
  report: {
    business_date: '2026-12-04',
    timezone: 'Asia/Manila',
    station: { id: 1, name: 'Main Gate' },
    categories: ['CASH_PRODUCT_SALE', 'CUSTOMER_RECEIVABLE', 'MISC'].map((key) => ({
      key, transaction_count: 0, amount: '0.00', pre_discount_amount: '0.00'
    })),
    subtotal: { transaction_count: 0, amount: '0.00' },
    senior_discounts: { transaction_count: 0, amount: '0.00' },
    total: { transaction_count: 0, amount: '0.00' }
  }
}

const refund = (status = 'PENDING_PAYOUT') => ({ data: {
  refund_number: 'REF-20261204-000001', or_number: 'OR#20261204-RETAIN-FULL-REFERENCE',
  station_name: 'Main Gate', refunded_at: '2026-12-04T00:00:00Z', payment_method: 'credit',
  misc_reference_number: 'MISC-1', processor_name: 'Manager A', reason: '<script>draft</script>',
  gross_amount: '100.00', discount_amount: '4.00', refund_amount: '96.00', receivable_adjustment_amount: status === 'NOT_REQUIRED' ? '96.00' : '30.00', cash_refund_amount: status === 'NOT_REQUIRED' ? '0.00' : '66.00',
  items: [{ item_name_snapshot: 'Original <Bread>', item_code_snapshot: 'B-01', unit_snapshot: 'PCS',
    refunded_quantity: '2.00', historical_unit_price: '50.00', gross_refund_amount: '100.00', allocated_discount_amount: '4.00', refund_amount: '96.00' }],
  payout: {
    status, pending_amount: status === 'PENDING_PAYOUT' ? '66.00' : '0.00',
    confirmed_amount: status === 'PAID_OUT' ? '66.00' : '0.00',
    funding_source: status === 'NOT_REQUIRED' ? null : 'ACCOUNTING_REFUND_FUNDS',
    paid_by_name: status === 'PAID_OUT' ? 'Payout User' : null,
    paid_at: status === 'PAID_OUT' ? '2026-12-04T01:00:00Z' : null,
    handover_reference: status === 'PAID_OUT' ? 'ACK<&>' : null
  }
} })

test('Cash print uses separate Record and Receipt wording, with historical Senior and MISC details', async () => {
  let status = 'PENDING_PAYOUT'
  let discounted = true
  const { handlers, windows, event } = harness({ fetch: async () => {
    const payload = refund(status)
    const amount = discounted ? '96.00' : '100.00'
    Object.assign(payload.data, {
      payment_method: 'cash', discount_amount: discounted ? '4.00' : '0.00',
      refund_amount: amount, receivable_adjustment_amount: '0.00', cash_refund_amount: amount
    })
    Object.assign(payload.data.items[0], {
      allocated_discount_amount: payload.data.discount_amount, refund_amount: amount, restock_quantity: '0.50'
    })
    Object.assign(payload.data.payout, {
      pending_amount: status === 'PENDING_PAYOUT' ? amount : '0.00',
      confirmed_amount: status === 'PAID_OUT' ? amount : '0.00'
    })
    return { ok: true, json: async () => payload }
  } })
  const print = () => handlers.get('refund:print')(event, 42, '1|cash-test')
  assert.equal((await print()).status, 'success')
  assert.match(windows[0].html, /REFUND RECORD/)
  assert.match(windows[0].html, /Outstanding Cash Payout<\/span><span>PHP 96\.00/)
  assert.match(windows[0].html, /Confirmed Cash Returned<\/span><span>PHP 0\.00/)
  assert.match(windows[0].html, /Allocated Senior Discount/)
  assert.match(windows[0].html, /MISC-1/)
  assert.match(windows[0].html, /Restocked 0\.5/)
  assert.doesNotMatch(windows[0].html, /Receivable Reduction|REFUND RECEIPT/)
  status = 'PAID_OUT'
  discounted = false
  assert.equal((await print()).status, 'success')
  assert.match(windows[1].html, /REFUND RECEIPT/)
  assert.match(windows[1].html, /Total Cash Refund<\/span><span>PHP 100\.00/)
  assert.match(windows[1].html, /Confirmed Cash Returned<\/span><span>PHP 100\.00/)
  assert.doesNotMatch(windows[1].html, /Receivable Reduction|Senior Discount|Outstanding Cash Payout/)
})

test('Refund IPC uses a fixed authorized read and reprints the current payout state', async () => {
  let state = 'PENDING_PAYOUT'
  const { handlers, windows, event } = harness({ fetch: async (url, options) => {
    assert.equal(url.href, 'http://pos.test/api/refunds/42')
    assert.equal(options.headers.Authorization, 'Bearer 1|print-test')
    assert.equal(options.redirect, 'error')
    return { ok: true, json: async () => refund(state) }
  } })
  const print = handlers.get('refund:print')
  assert.equal((await print(event, { html: '<script>' }, '1|print-test')).status, 'error')
  assert.equal((await print(event, 42, 'bad\r\ntoken')).status, 'error')
  assert.equal((await print(event, 42, '1|print-test')).status, 'success')
  assert.match(windows[0].html, /REFUND RECORD/)
  assert.match(windows[0].html, /PENDING PAYOUT/)
  assert.match(windows[0].html, /Cash Returned<\/span><span>PHP 0\.00/)
  assert.match(windows[0].html, /&lt;script&gt;draft&lt;\/script&gt;/)
  assert.match(windows[0].html, /OR#20261204-RETAIN-FULL-REFERENCE/)
  assert.equal(windows[0].printOptions.usePrinterDefaultPageSize, true)

  state = 'PAID_OUT'
  assert.equal((await print(event, 42, '1|print-test')).status, 'success')
  assert.match(windows[1].html, /REFUND RECEIPT/)
  assert.match(windows[1].html, /Cash Returned<\/span><span>PHP 66\.00/)
  assert.match(windows[1].html, /Payout User/)
  assert.match(windows[1].html, /ACK&lt;&amp;&gt;/)
  state = 'NOT_REQUIRED'
  assert.equal((await print(event, 42, '1|print-test')).status, 'success')
  assert.match(windows[2].html, /Payout Not Required/)
  assert.match(windows[2].html, /Cash Returned<\/span><span>PHP 0\.00/)
})

test('Refund printing rejects inconsistent payout and historical amounts before showing a dialog', async () => {
  const payload = refund()
  const { handlers, windows, event } = harness({ fetch: async () => ({ ok: true, json: async () => payload }) })
  const print = handlers.get('refund:print')
  payload.data.payout.confirmed_amount = '66.00'
  assert.equal((await print(event, 42, '1|print-test')).status, 'error')
  payload.data.payout.confirmed_amount = '0.00'
  payload.data.items[0].allocated_discount_amount = '3.00'
  assert.equal((await print(event, 42, '1|print-test')).status, 'error')
  assert.equal(windows.length, 0)
})

test('Refund printing refuses missing authorization, malformed data, and obsolete jobs', async () => {
  for (const response of [
    { ok: false, status: 403 },
    { ok: false, status: 404 },
    { ok: true, json: async () => refund('invalid') }
  ]) {
    const { handlers, windows, event } = harness({ fetch: async () => response })
    assert.equal((await handlers.get('refund:print')(event, 42, '1|probe')).status, 'error')
    assert.equal(windows.length, 0)
  }
  const { handlers, listeners, windows, event } = harness({ fetch: async (_url, options) => {
    await new Promise((resolve) => options.signal.addEventListener('abort', resolve, { once: true }))
    return { ok: true, json: async () => refund() }
  } })
  const pending = handlers.get('refund:print')(event, 42, '1|probe')
  listeners.get('printing:invalidate')(event)
  assert.equal((await pending).status, 'cancelled')
  assert.equal(windows.length, 0)
})

test('Daily Reading IPC validates input, prevents overlapping jobs and dispatches via the visible dialog', async () => {
  const { handlers, windows, event } = harness()
  const print = handlers.get('dailyReading:print')
  assert.equal((await print(event, null)).status, 'error')
  assert.equal(windows.length, 0)
  const pending = print(event, payload)
  assert.equal((await print(event, payload)).status, 'error')
  assert.equal((await pending).status, 'success')
  assert.equal(windows.length, 1)
  assert.match(windows[0].html, /DAILY READING/)
  assert.match(windows[0].html, /@bottom-left[^}]+italic 400 7\.5pt/)
  assert.match(windows[0].html, /@bottom-right[^}]+counter\(pages\)[^}]+font: 400 7\.5pt/)
  assert.equal(windows[0].options.webPreferences.sandbox, true)
  assert.equal(windows[0].options.webPreferences.nodeIntegration, false)
  assert.equal(windows[0].printOptions.silent, false)
  assert.equal(windows[0].printOptions.usePrinterDefaultPageSize, true)
  assert.equal(windows[0].destroyed, true)
  assert.equal((await print(event, payload)).status, 'success')
})

test('reports missing printers, cancellation, driver errors and rendering failures', async () => {
  for (const [options, status, windowCount] of [
    [{ printers: [] }, 'error', 0],
    [{ reason: 'Print job canceled' }, 'cancelled', 1],
    [{ reason: 'Driver unavailable' }, 'error', 1],
    [{ loadFails: true }, 'error', 1]
  ]) {
    const { handlers, windows, event } = harness(options)
    assert.equal((await handlers.get('dailyReading:print')(event, payload)).status, status)
    assert.equal(windows.length, windowCount)
    assert.ok(windows.every((window) => window.destroyed))
  }
})

test('POS receipt still dispatches using the original narrow receipt document', async () => {
  const { handlers, windows, event } = harness()
  const receipt = {
    transactionType: 'SALE', orderNumber: 'ORDER1', orNumber: 'OR#20261204000001',
    orderedAt: '2026-12-04T02:00:00Z', paymentMethod: 'cash',
    subtotalAmount: '10.00', discountAmount: '0.00', totalAmount: '10.00',
    cashReceived: '10.00', changeAmount: '0.00', station: { name: 'Main Gate' }, cashier: { name: 'Cashier' },
    items: [{ itemCode: 'A', itemName: 'Bread', unit: 'pc', quantity: '1.00', unitPrice: '10.00', subtotal: '10.00' }]
  }
  assert.equal((await handlers.get('receipt:print')(event, receipt)).status, 'success')
  assert.match(windows[0].html, /width:67mm/)
  assert.match(windows[0].html, /SALE RECEIPT/)
  assert.match(windows[0].html, /@bottom-left[^}]+Date and Time Printed:[^}]+italic 400 8pt/)
  assert.match(windows[0].html, /@bottom-right[^}]+counter\(pages\)/)
  assert.equal(windows[0].destroyed, true)

  const misc = { ...receipt, transactionType: 'MISC', miscReferenceNumber: 'REF-1', miscPayerName: 'Organization', miscDescription: null }
  assert.equal((await handlers.get('receipt:print')(event, misc)).status, 'success')
  assert.match(windows[1].html, /MISC RECEIPT/)
  assert.doesNotMatch(windows[1].html, /Details/)
})

test('Cashier Report prints the selected Station snapshot and escapes historical item text', async () => {
  const { handlers, windows, event } = harness()
  const print = handlers.get('cashierReport:print')
  const report = {
    filters: { stationId: 2, from: '2026-12-01', to: '2026-12-04' },
    stations: [{ id: 1, name: 'Foreign Station' }, { id: 2, name: 'Main Gate' }],
    cashiers: [{
      cashier: { id: 8, name: 'Cashier A' },
      items: [
        { itemCode: '01', itemName: '<Bread>', unit: 'pc', quantity: '2.00', unitPrice: '12.50', amount: '25.00' },
        { itemCode: 'N-1', itemName: 'Rice', unit: 'cup', quantity: '15.00', unitPrice: '15.00', amount: '225.00' },
        { itemCode: 'N-2', itemName: 'Grain', unit: 'kg', quantity: '2.00', unitPrice: '0.01', amount: '0.04' }
      ],
      subtotal: '250.04', seniorDiscountTotal: '11.00', total: '239.04'
    }, {
      cashier: { id: 9, name: 'Cashier B' },
      items: [{ itemCode: 'N-3', itemName: 'Tea', unit: 'cup', quantity: '1.00', unitPrice: '15.00', amount: '15.00' }],
      subtotal: '15.00', seniorDiscountTotal: '0.00', total: '15.00'
    }]
  }
  assert.equal((await print(event, { ...report, stations: [] })).status, 'error')
  for (const fields of [{ subtotal: undefined }, { subtotal: '250' }, { seniorDiscountTotal: '-0.00' }, { total: 'invalid' }]) {
    assert.equal((await print(event, { ...report, cashiers: [{ ...report.cashiers[0], ...fields }] })).status, 'error')
  }
  assert.equal((await print(event, report)).status, 'success')
  assert.match(windows[0].html, /Main Gate/)
  assert.match(windows[0].html, /&lt;Bread&gt;/)
  assert.match(windows[0].html, /<td>N-1<\/td><td>Rice<\/td><td>15\.00 cup<\/td><td>15\.00<\/td><td>225\.00<\/td>/)
  assert.match(windows[0].html, /<td>N-2<\/td><td>Grain<\/td><td>2\.00 kg<\/td><td>0\.01<\/td><td>0\.04<\/td>/)
  assert.match(windows[0].html, /<th>Item Code<\/th><th>Item Name<\/th><th>Qty with Unit<\/th><th>Price<\/th><th>Amount<\/th>/)
  assert.match(windows[0].html, /Cashier A[\s\S]*Subtotal<\/th><td>PHP 250\.04<\/td>[\s\S]*Senior Discounts<\/th><td>−PHP 11\.00<\/td>[\s\S]*Total<\/th><td>PHP 239\.04<\/td>/)
  assert.match(windows[0].html, /Cashier B[\s\S]*Subtotal<\/th><td>PHP 15\.00<\/td>[\s\S]*Senior Discounts<\/th><td>PHP 0\.00<\/td>[\s\S]*Total<\/th><td>PHP 15\.00<\/td>/)
  assert.doesNotMatch(windows[0].html, /Foreign Station|<Bread>/)
  assert.doesNotMatch(windows[0].html, /Currency: PHP/)
  assert.match(windows[0].html, /font: 10pt\/1\.35 "Courier New", monospace/)
  assert.match(windows[0].html, /\.report-header h1 \{ font-size: 13pt;/)
  assert.ok(windows[0].html.includes(`class="report-header__logo" src="${logo}"`))
  assert.match(windows[0].html, /img-src data:/)
  assert.match(windows[0].html, /<hr>\s*<p>TIN: 621-400-00<\/p>\s*<h1>CASHIER REPORT<\/h1>/)
  assert.match(windows[0].html, /<p>Station: Main Gate<\/p><p>Business Period: Dec 1, 2026 to Dec 4, 2026<\/p>/)
  assert.match(windows[0].html, /<\/section>\s*<div class="report-end"><hr><em>Nothing Follows<\/em><\/div>\s*<\/html>$/)
  assert.equal(windows[0].html.match(/Nothing Follows/g)?.length, 1)
  assert.match(windows[0].html, /@bottom-left[^}]+This document was generated by University Point of Sale System, on \d{2}-\d{2}-\d{4} \d{1,2}:\d{2} (?:AM|PM)[^}]+italic 400 7\.5pt/)
  assert.match(windows[0].html, /@bottom-right[^}]+counter\(pages\)[^}]+font: 400 7\.5pt/)
  assert.equal(windows[0].printOptions.silent, false)
})

test('Credit Monitoring fetches authorized rows and prints exactly ten columns on A4 landscape', async () => {
  const orNumber = 'OR#20261209000001-legacy-complete'
  const { handlers, windows, event } = harness({
    fetch: async (url, options) => {
      assert.equal(url.href, 'http://pos.test/api/credit-monitoring/print?search=ORDER')
      assert.equal(options.headers.Authorization, 'Bearer 1|print-test')
      assert.equal(options.redirect, 'error')
      return { ok: true, json: async () => ({
        rows: ['Main Gate', 'Homestay & Annex'].map((stationName) => ({
          orNumber, stationName, transactionType: 'SALE', orderedAt: '2026-12-09T00:30:00Z', customerName: '<Customer>',
          totalAmount: '300.00', totalPaid: '100.00', outstandingBalance: '200.00', ageDays: 3, status: 'PARTIALLY_PAID'
        })),
        totalOutstanding: '400.00', reconciliation: { creditAmount: '600.00', totalPaid: '200.00', receivableReductions: '0.00', outstanding: '400.00', confirmedCashReturned: '0.00', pendingCashPayout: '50.00' }, stationName: 'All Stations', fromDate: '2026-12-01', toDate: '2026-12-09'
      }) }
    }
  })
  const result = await handlers.get('creditMonitoring:print')(event, { search: 'ORDER', stationName: 'Spoofed' }, '1|print-test')
  assert.equal(result.status, 'success')
  const { html, printOptions } = windows[0]
  assert.deepEqual([...html.matchAll(/<th scope="col">([^<]+)/g)].map(([, label]) => label),
    ['O.R Number', 'Station', 'Type', 'Date', 'Customer', 'Credit Amount', 'Total Paid', 'Outstanding', 'Age', 'Status'])
  for (const value of [orNumber, 'Main Gate', 'Homestay &amp; Annex', '&lt;Customer&gt;', '₱400.00']) assert.ok(html.includes(value), value)
  assert.ok(html.includes(`class="report-header__logo" src="${logo}"`))
  assert.match(html, /<hr>\s*<p>TIN: 621-400-00<\/p>\s*<h1>CREDIT MONITORING<\/h1>/)
  assert.match(html, /<p>Station: All Stations<\/p>/)
  assert.match(html, /<p>Business Period: Dec 1, 2026 to Dec 9, 2026<\/p>/)
  assert.match(html, /<div class="total">[\s\S]*<\/div>\s*<div class="report-end"><hr><em>Nothing Follows<\/em><\/div><\/html>$/)
  assert.doesNotMatch(html, /Order No\.|Printed by|Spoofed|Actions/i)
  assert.match(html, /font: 10pt\/1\.35 "Courier New", monospace/)
  assert.match(html, /\.report-header h1 \{ font-size: 13pt;/)
  assert.match(html, /font: italic 400 7\.5pt "Courier New", monospace/)
  assert.match(html, /@bottom-left[^}]+This document was generated by University Point of Sale System, on \d{2}-\d{2}-\d{4} \d{1,2}:\d{2} (?:AM|PM)[^}]+italic 400 7\.5pt/)
  assert.match(html, /@bottom-right[^}]+counter\(page\)[^}]+counter\(pages\)[^}]+font: 400 7\.5pt "Courier New"/)
  assert.match(html, /size: A4 landscape;/)
  assert.match(html, /Pending Cash Payout: ₱50\.00/)
  assert.match(html, /Historical Refund Reconciliation/)
  assert.doesNotMatch(html, /Historical Refund Debt Reduction|Historical Cash Returned/)
  assert.equal(printOptions.pageSize, 'A4')
  assert.equal(printOptions.landscape, true)
})

test('ordinary Credit Monitoring prints only the three filtered totals', async () => {
  const { handlers, windows, event } = harness({ fetch: async () => ({
    ok: true, json: async () => ({
      rows: [], totalOutstanding: '1000.00', stationName: 'Main Gate', fromDate: null, toDate: null,
      reconciliation: { creditAmount: '1500.00', totalPaid: '500.00', outstanding: '1000.00',
        receivableReductions: '0.00', confirmedCashReturned: '0.00', pendingCashPayout: '0.00' }
    })
  }) })
  assert.equal((await handlers.get('creditMonitoring:print')(event, {}, '1|print-test')).status, 'success')
  const html = windows[0].html
  assert.match(html, /Total Credit Amount: ₱1,500\.00/)
  assert.match(html, /Total Payments Received: ₱500\.00/)
  assert.match(html, /Total Outstanding: ₱1,000\.00/)
  assert.doesNotMatch(html, /Historical Refund Reconciliation|Historical Cash Returned|Pending Cash Payout/)
})

test('Credit Monitoring does not print a rejected backend request', async () => {
  const { handlers, windows, event } = harness({ fetch: async () => ({ ok: false }) })
  assert.equal((await handlers.get('creditMonitoring:print')(event, {}, '1|print-test')).status, 'error')
  assert.equal(windows.length, 0)
})

test('session changes discard a pending report before native print opens', async () => {
  let release
  const pendingPrinters = new Promise((resolve) => { release = resolve })
  const { handlers, listeners, windows, event } = harness()
  event.sender.getPrintersAsync = () => pendingPrinters
  const pending = handlers.get('dailyReading:print')(event, payload)
  listeners.get('printing:invalidate')(event)
  release(['Test printer'])
  assert.equal((await pending).status, 'cancelled')
  assert.equal(windows.length, 0)
  assert.equal((await handlers.get('dailyReading:print')(event, payload)).status, 'success')
})

test('obsolete Credit Monitoring fetch is cancelled before printer discovery', async () => {
  let release
  const response = new Promise((resolve) => { release = resolve })
  const { handlers, listeners, windows, event } = harness({ fetch: async () => response })
  const pending = handlers.get('creditMonitoring:print')(event, {}, '1|print-test')
  listeners.get('printing:invalidate')(event)
  release({ ok: true })
  assert.equal((await pending).status, 'cancelled')
  assert.equal(windows.length, 0)
})
test('Cashier printing preserves the original cashier and the Refund-only total without printing Refund details', async () => {
  const { handlers, windows, event } = harness()
  const data = {
    filters: { from: '2026-12-12', to: '2026-12-12', stationId: 1 },
    stations: [{ id: 1, name: 'Main Gate' }],
    refundPages: { current: 1, last: 1, total: 1 },
    cashiers: [{ cashier: { id: 1, name: 'Historical Cashier' }, items: [], subtotal: '0.00', seniorDiscountTotal: '0.00',
      salesBeforeRefunds: '0.00', refundCount: 1, refundTotal: '250.00', total: '-250.00',
      refunds: [{ refundNumber: 'REF-1', orNumber: 'OR#1', refundedAt: '2026-12-12T03:30:00Z', processorName: '<Manager>', amount: '250.00' }]
    }]
  }
  assert.equal((await handlers.get('cashierReport:print')(event, data)).status, 'success')
  assert.match(windows[0].html, /Historical Cashier/)
  assert.match(windows[0].html, /Refunds \(1\)<\/th><td>−PHP 250\.00[\s\S]*>Total<\/th><td>PHP -250\.00/)
  assert.doesNotMatch(windows[0].html, /REF-1|&lt;Manager&gt;|Refund Adjustments|Detail page/)
  assert.equal((windows[0].html.match(/<table>/g) ?? []).length, 1)
  data.cashiers[0].total = '250.00'
  assert.equal((await handlers.get('cashierReport:print')(event, data)).status, 'error')
})
