import assert from 'node:assert/strict'
import test from 'node:test'
import { runInNewContext } from 'node:vm'
import { fileURLToPath } from 'node:url'
import { buildSync } from 'esbuild'

const source = buildSync({
  entryPoints: [fileURLToPath(new URL('../electron/ipc/printing.ts', import.meta.url))],
  bundle: true,
  platform: 'node',
  external: ['electron'],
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
  assert.match(windows[0].html, /@bottom-left[^}]+Date and Time Printed:/)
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
  assert.match(windows[0].html, /h1 \{ font-size: 13pt; \}/)
  assert.match(windows[0].html, /<header><strong>CENTRAL MINDANAO UNIVERSITY<\/strong><p>University HomeStay<\/p><h1>CASHIER REPORT<\/h1><\/header>/)
  assert.match(windows[0].html, /<p>Station: Main Gate<\/p><p>Business Period: Dec 1, 2026 to Dec 4, 2026<\/p>/)
  assert.match(windows[0].html, /@bottom-left[^}]+Date and Time Printed:/)
  assert.equal(windows[0].printOptions.silent, false)
})

test('Credit Monitoring fetches authorized rows and prints exactly ten columns on Legal landscape', async () => {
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
        totalOutstanding: '400.00', stationName: 'All Stations', fromDate: '2026-12-01', toDate: '2026-12-09'
      }) }
    }
  })
  const result = await handlers.get('creditMonitoring:print')(event, { search: 'ORDER', stationName: 'Spoofed' }, '1|print-test')
  assert.equal(result.status, 'success')
  const { html, printOptions } = windows[0]
  assert.deepEqual([...html.matchAll(/<th scope="col">([^<]+)/g)].map(([, label]) => label),
    ['O.R Number', 'Station', 'Type', 'Date', 'Customer', 'Credit Amount', 'Total Paid', 'Outstanding', 'Age', 'Status'])
  for (const value of [orNumber, 'Main Gate', 'Homestay &amp; Annex', '&lt;Customer&gt;', '₱400.00']) assert.ok(html.includes(value), value)
  assert.match(html, /<strong>CENTRAL MINDANAO UNIVERSITY<\/strong>/)
  assert.match(html, /<strong>CREDIT MONITORING REPORT<\/strong>/)
  assert.match(html, /<p>Station: All Stations<\/p>/)
  assert.match(html, /<p>Business Period: Dec 1, 2026 to Dec 9, 2026<\/p>/)
  assert.doesNotMatch(html, /Order No\.|Printed by|Spoofed|Actions/i)
  assert.match(html, /font: 10pt\/1\.35 "Courier New", monospace/)
  assert.match(html, /font: 400 11pt\/1\.45 "Courier New", monospace/)
  assert.match(html, /font: italic 400 8pt "Courier New", monospace/)
  assert.match(html, /@bottom-left[^}]+Date and Time Printed:[^}]+italic 400 8pt/)
  assert.match(html, /@bottom-right[^}]+counter\(page\)/)
  assert.match(html, /size: legal landscape;/)
  assert.equal(printOptions.pageSize, 'Legal')
  assert.equal(printOptions.landscape, true)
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
