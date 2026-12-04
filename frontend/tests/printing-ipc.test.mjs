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

function harness({ printers = ['Test printer'], reason = '', loadFails = false } = {}) {
  const handlers = new Map()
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
    module,
    require: () => ({ BrowserWindow, ipcMain: { handle: (channel, handler) => handlers.set(channel, handler) } })
  })
  module.exports.registerPrintingIpc()
  return { handlers, windows, event: { sender: { id: 1, getPrintersAsync: async () => printers } } }
}

const payload = {
  printedBy: 'Operator',
  report: {
    business_date: '2026-12-04',
    timezone: 'Asia/Manila',
    station: { id: 1, name: 'Main Gate' },
    categories: ['CASH_PRODUCT_SALE', 'CUSTOMER_RECEIVABLE', 'MISC'].map((key) => ({
      key, transaction_count: 0, amount: '0.00'
    })),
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
  assert.equal(windows[0].destroyed, true)
})

test('Cashier Report prints the selected Station snapshot and escapes historical item text', async () => {
  const { handlers, windows, event } = harness()
  const print = handlers.get('cashierReport:print')
  const report = {
    filters: { stationId: 2, from: '2026-12-01', to: '2026-12-04' },
    stations: [{ id: 1, name: 'Foreign Station' }, { id: 2, name: 'Main Gate' }],
    cashiers: [{
      cashier: { id: 8, name: 'Cashier A' },
      items: [{ itemCode: '01', itemName: '<Bread>', unit: 'pc', quantity: '2.00', unitPrice: '12.50', amount: '25.00' }],
      total: '23.00'
    }]
  }
  assert.equal((await print(event, { ...report, stations: [] })).status, 'error')
  assert.equal((await print(event, report)).status, 'success')
  assert.match(windows[0].html, /Main Gate/)
  assert.match(windows[0].html, /&lt;Bread&gt;/)
  assert.match(windows[0].html, /PHP 23\.00/)
  assert.doesNotMatch(windows[0].html, /Foreign Station|<Bread>/)
  assert.doesNotMatch(windows[0].html, /Currency: PHP/)
  assert.match(windows[0].html, /<footer><em>Printed on .*\b(?:AM|PM) \(Manila\)<\/em><\/footer>/)
  assert.equal(windows[0].printOptions.silent, false)
})
