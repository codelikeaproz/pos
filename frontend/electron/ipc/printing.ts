import { BrowserWindow, ipcMain } from 'electron'
import { CASHIER_REPORT_PRINT, CREDIT_MONITORING_PRINT, DAILY_READING_PRINT, PRINTERS_GET, PRINT_INVALIDATE, RECEIPT_PRINT, REFUND_PRINT } from './channels'
import { cashierReportDocument } from './cashierReportDocument'
import { creditMonitoringDocument } from './creditMonitoringDocument'
import { dailyReadingDocument } from './dailyReadingDocument'
import { printFooter } from './printFooter'
import { refundDocument } from './refundDocument'

export const RECEIPT_COLUMNS = 32

type ReceiptItem = {
  itemCode: string
  itemName: string
  unit: string
  quantity: string
  unitPrice: string
  subtotal: string
}

type SaleReceiptPrintData = {
  transactionType: 'SALE' | 'MISC'
  orderNumber: string
  orNumber: string
  orderedAt: string
  paymentMethod: 'cash' | 'credit'
  miscReferenceNumber: string | null
  miscPayerName: string | null
  miscDescription: string | null
  subtotalAmount: string
  discountAmount: string
  taxStatusSnapshot: 'NON_VAT' | null
  vatRateSnapshot: string | null
  vatExemptSales: string | null
  totalAmount: string
  customerCount: number | null
  seniorCount: number | null
  seniorName: string | null
  seniorIdNumber: string | null
  status?: 'COMPLETED' | 'PARTIALLY_VOIDED' | 'VOIDED'
  voidAmount?: string
  netAmount?: string
  cashReceived: string | null
  changeAmount: string | null
  station: { name: string }
  cashier: { name: string }
  customer: { name: string } | null
  items: ReceiptItem[]
}

export type ReceiptPrintData = SaleReceiptPrintData

export type PrintResult = { status: 'success' | 'cancelled' | 'error'; message: string }

const text = (value: unknown, maximum = 160): string => typeof value === 'string' ? value.trim().slice(0, maximum) : ''
const money = (value: string): string => `PHP ${Number(value).toFixed(2)}`
const quantity = (value: string): string => Number(value).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1')
const line = (label: string, value: string): string => `${label}${value.padStart(Math.max(1, RECEIPT_COLUMNS - label.length))}`
const center = (value: string): string => value.padStart(Math.floor((RECEIPT_COLUMNS + value.length) / 2))
const wrap = (value: string): string[] => value.replace(/\s+/g, ' ').match(new RegExp(`.{1,${RECEIPT_COLUMNS}}`, 'g')) ?? ['']
const decimal = (value: string): boolean => /^\d+(?:\.\d+)?$/.test(value) && Number.isFinite(Number(value))

function parseReceipt(value: unknown): ReceiptPrintData | null {
  if (!value || typeof value !== 'object') return null
  const order = value as Record<string, unknown>
  const party = (candidate: unknown): { name: string } | null => {
    if (!candidate || typeof candidate !== 'object') return null
    const name = text((candidate as Record<string, unknown>).name)
    return name ? { name } : null
  }
  const items = Array.isArray(order.items) ? order.items.map((candidate): ReceiptItem | null => {
    if (!candidate || typeof candidate !== 'object') return null
    const item = candidate as Record<string, unknown>
    const parsed = {
      itemCode: text(item.itemCode, 80), itemName: text(item.itemName), unit: text(item.unit, 40),
      quantity: text(item.quantity, 30), unitPrice: text(item.unitPrice, 30), subtotal: text(item.subtotal, 30)
    }
    return parsed.itemName && [parsed.quantity, parsed.unitPrice, parsed.subtotal].every(decimal) ? parsed : null
  }) : []
  const paymentMethod = order.paymentMethod === 'cash' || order.paymentMethod === 'credit' ? order.paymentMethod : null
  const station = party(order.station)
  const cashier = party(order.cashier)
  const customer = party(order.customer)
  const parsed = {
    transactionType: order.transactionType === 'MISC' ? 'MISC' as const : 'SALE' as const,
    orderNumber: text(order.orderNumber, 100), orNumber: text(order.orNumber, 100), orderedAt: text(order.orderedAt, 50), paymentMethod,
    miscReferenceNumber: order.miscReferenceNumber === null || order.miscReferenceNumber === undefined ? null : text(order.miscReferenceNumber, 100),
    miscPayerName: order.miscPayerName === null || order.miscPayerName === undefined ? null : text(order.miscPayerName),
    miscDescription: order.miscDescription === null || order.miscDescription === undefined ? null : text(order.miscDescription, 500),
    subtotalAmount: text(order.subtotalAmount, 30), discountAmount: text(order.discountAmount, 30), totalAmount: text(order.totalAmount, 30),
    taxStatusSnapshot: order.taxStatusSnapshot === 'NON_VAT' ? 'NON_VAT' as const : null,
    vatRateSnapshot: order.vatRateSnapshot === null || order.vatRateSnapshot === undefined ? null : text(order.vatRateSnapshot, 30),
    vatExemptSales: order.vatExemptSales === null || order.vatExemptSales === undefined ? null : text(order.vatExemptSales, 30),
    customerCount: Number.isInteger(order.customerCount) ? order.customerCount as number : null,
    seniorCount: Number.isInteger(order.seniorCount) ? order.seniorCount as number : null,
    seniorName: order.seniorName === null || order.seniorName === undefined ? null : text(order.seniorName),
    seniorIdNumber: order.seniorIdNumber === null || order.seniorIdNumber === undefined ? null : text(order.seniorIdNumber, 100),
    status: order.status === 'VOIDED' || order.status === 'PARTIALLY_VOIDED' ? order.status : 'COMPLETED' as const,
    voidAmount: order.voidAmount === undefined ? '0.00' : text(order.voidAmount, 30),
    netAmount: order.netAmount === undefined ? text(order.totalAmount, 30) : text(order.netAmount, 30),
    cashReceived: order.cashReceived === null ? null : text(order.cashReceived, 30),
    changeAmount: order.changeAmount === null ? null : text(order.changeAmount, 30), station, cashier, customer,
    items: items.filter((item): item is ReceiptItem => item !== null)
  }
  const amounts = [parsed.subtotalAmount, parsed.discountAmount, parsed.totalAmount, parsed.voidAmount, parsed.netAmount, ...(parsed.vatRateSnapshot === null ? [] : [parsed.vatRateSnapshot]), ...(parsed.vatExemptSales === null ? [] : [parsed.vatExemptSales]), ...(paymentMethod === 'cash' ? [parsed.cashReceived, parsed.changeAmount] : [])]
  if (!parsed.orderNumber || !/^OR#\d{14}$/.test(parsed.orNumber) || !Date.parse(parsed.orderedAt) || !paymentMethod || !station || !cashier || (paymentMethod === 'credit' && !customer) || parsed.items.length !== items.length || parsed.items.length === 0 || amounts.some((amount) => !amount || !decimal(amount)) || (Number(parsed.discountAmount) > 0 && (!parsed.seniorName || !parsed.seniorIdNumber)) || (parsed.transactionType === 'MISC' && (!parsed.miscReferenceNumber || !parsed.miscPayerName))) return null
  return parsed as SaleReceiptPrintData
}

export function formatPrintReceipt(order: ReceiptPrintData): string {
  const rule = '-'.repeat(RECEIPT_COLUMNS)
  const output = [
    '',
    center('HEADER'),
    center('CENTRAL MINDANAO UNIVERSITY'),
    center('UNIVERSITY HOMESTAY'),
    center('MUSUAN PEAK'),
    center('MUSUAN, MARAMAG, BUKIDNON'),
    center('TIN: 621-400-000'), center('NON-VAT'), '',
    center(order.transactionType === 'MISC' ? 'MISC RECEIPT' : 'SALE RECEIPT'), '',
    ...(order.status === 'VOIDED' ? [center('*** VOIDED ***'), ''] : order.status === 'PARTIALLY_VOIDED' ? [center('** PARTIALLY VOIDED **'), ''] : []),
    ...wrap(`O.R No. : ${order.orNumber}`), ...wrap(`Order   : ${order.orderNumber}`), ...wrap(`Station : ${order.station.name}`),
    ...wrap(`Date    : ${new Intl.DateTimeFormat('en-PH', { timeZone: 'Asia/Manila', dateStyle: 'medium', timeStyle: 'short' }).format(new Date(order.orderedAt))}`),
    ...wrap(`Cashier : ${order.cashier.name}`), ...wrap(`Customer: ${order.customer?.name ?? 'Walk-in'}`),
    ...(order.transactionType === 'MISC' ? [...wrap(`Ref No. : ${order.miscReferenceNumber}`), ...wrap(`Payer   : ${order.miscPayerName}`), ...(order.miscDescription?.trim() ? wrap(`Details : ${order.miscDescription}`) : [])] : []),
    `Payment : ${order.paymentMethod === 'credit' ? 'CREDIT / UTANG' : 'CASH'}`, rule
  ]
  for (const item of order.items) {
    output.push(...wrap(item.itemName), ...wrap(`  ${quantity(item.quantity)} ${item.unit} x ${money(item.unitPrice)}`), line('  Item total', money(item.subtotal)))
  }
  output.push(rule, line('Subtotal', money(order.subtotalAmount)))
  if (Number(order.discountAmount) > 0) {
    output.push(...wrap(`Senior: ${order.seniorName}`), ...wrap(`Senior ID: ${order.seniorIdNumber}`), line('Senior Discount', `-${money(order.discountAmount)}`), line('Customers', String(order.customerCount ?? 0)))
  }
  output.push(line(order.transactionType === 'MISC' ? 'MISCELLANEOUS' : 'GROSS TOTAL', money(order.totalAmount)))
  if (Number(order.voidAmount) > 0) output.push(line('Void Amount', `-${money(order.voidAmount!)}`))
  output.push(line('NET TOTAL', money(order.netAmount ?? order.totalAmount)))
  output.push(line('NON-VAT Sales', money(order.vatExemptSales ?? order.netAmount ?? order.totalAmount)), line('Amount Due', money(order.netAmount ?? order.totalAmount)))
  if (order.paymentMethod === 'cash') output.push(line('Cash Received', money(order.cashReceived!)), line('Change', money(order.changeAmount!)))
  output.push(rule, '', 'Thank you for your purchase!'.padStart((RECEIPT_COLUMNS + 28) / 2), '', '')
  return output.join('\n')
}

const escapeHtml = (value: string): string => value.replace(/[&<>]/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[character]!)

async function printText(content: string, now: Date, signal: AbortSignal): Promise<PrintResult> {
  const html = `<!doctype html><meta charset="utf-8"><title>Receipt</title><style>${printFooter(now, 'receipt')}body{box-sizing:border-box;width:67mm;margin:2mm 0 0;padding:0;color:#000;background:#fff;font:400 10pt/1.25 "Courier New",monospace;white-space:pre-wrap}pre{margin:0}</style><pre>${escapeHtml(content)}</pre>`
  return printDocument(html, 'receipt', signal)
}

const obsoletePrint: PrintResult = { status: 'cancelled', message: 'Printing was cancelled because the session changed.' }

async function printDocument(html: string, title: 'receipt' | 'Refund Document' | 'Daily Reading' | 'Cashier Report' | 'Credit Monitoring Report', signal: AbortSignal): Promise<PrintResult> {
  const receipt = title === 'receipt'
  const failure: PrintResult = { status: 'error', message: `${title} could not be sent to the printer. Check the printer and driver in Windows, then try again.` }
  let printWindow: BrowserWindow | undefined
  try {
    if (signal.aborted) return obsoletePrint
    printWindow = new BrowserWindow({ show: false, webPreferences: { contextIsolation: true, nodeIntegration: false, sandbox: true } })
    await printWindow.loadURL(`data:text/html;charset=utf-8,${encodeURIComponent(html)}`)
    if (signal.aborted) return obsoletePrint
    const contents = printWindow.webContents
    const options = title === 'Credit Monitoring Report'
      ? { pageSize: 'A4' as const, landscape: true }
      : { usePrinterDefaultPageSize: true, margins: { marginType: 'printableArea' as const } }
    const result = await new Promise<PrintResult>((resolve) => {
      const cancel = () => resolve(obsoletePrint)
      signal.addEventListener('abort', cancel, { once: true })
      contents.print({ silent: false, printBackground: false, ...options }, (success, failureReason) => {
        signal.removeEventListener('abort', cancel)
        if (signal.aborted) { resolve(obsoletePrint); return }
        if (success) resolve({ status: 'success', message: receipt ? 'Receipt was sent to the selected printer.' : `${title} sent to printer.` })
        else if (/cancel/i.test(failureReason)) resolve({ status: 'cancelled', message: receipt ? 'Printing was cancelled. The completed Order remains saved.' : `${title} printing was cancelled.` })
        else resolve(receipt ? { status: 'error', message: `Printing failed${failureReason ? `: ${failureReason}` : '.'} The completed Order remains saved.` } : failure)
      })
    })
    return result
  } catch (error) {
    return receipt ? { status: 'error', message: `Printing failed: ${error instanceof Error ? error.message : 'Unable to load print document'}. The completed Order remains saved.` } : failure
  } finally {
    if (printWindow && !printWindow.isDestroyed()) printWindow.destroy()
  }
}

export function registerPrintingIpc(creditApiBase = ''): void {
  const jobs = new Map<number, AbortController>()
  ipcMain.on(PRINT_INVALIDATE, (event) => jobs.get(event.sender.id)?.abort())
  ipcMain.handle(PRINTERS_GET, async (event) => (await event.sender.getPrintersAsync()).map(({ name, displayName, description }) => ({ name, displayName, description })))

  function withPrintJob(senderId: number, run: (now: Date, signal: AbortSignal) => Promise<PrintResult>): Promise<PrintResult> {
    if (jobs.has(senderId)) return Promise.resolve({ status: 'error', message: 'A print request is already in progress.' })
    const job = new AbortController()
    jobs.set(senderId, job)
    return run(new Date(), job.signal).finally(() => jobs.delete(senderId))
  }

  ipcMain.handle(RECEIPT_PRINT, (event, value: unknown) => withPrintJob(event.sender.id, async (now, signal) => {
    const order = parseReceipt(value)
    return order ? printText(formatPrintReceipt(order), now, signal) : { status: 'error', message: 'Printing failed: invalid receipt data. The completed Order remains saved.' }
  }))
  ipcMain.handle(REFUND_PRINT, (event, refundId: unknown, token: unknown) => withPrintJob(event.sender.id, async (now, signal) => {
    if (typeof refundId !== 'number' || !Number.isSafeInteger(refundId) || refundId <= 0
      || typeof token !== 'string' || !/^[\w|.-]{1,512}$/.test(token)) {
      return { status: 'error', message: 'An authorized Refund and current session are required for printing.' }
    }
    try {
      const url = new URL(creditApiBase.trim().replace(/\/+$/, '') + '/api/refunds/' + refundId)
      const response = await fetch(url, {
        headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
        redirect: 'error',
        signal: AbortSignal.any([signal, AbortSignal.timeout(30_000)])
      })
      if (signal.aborted) return obsoletePrint
      if (!response.ok) return { status: 'error', message: 'This Refund is unavailable for printing in the current session.' }
      const html = refundDocument(await response.json(), now)
      if (signal.aborted) return obsoletePrint
      if (!html) return { status: 'error', message: 'The Refund document data could not be verified. Reload the Refund and try again.' }
      if (!(await event.sender.getPrintersAsync()).length) {
        return { status: 'error', message: 'No printer found. Add or reconnect a printer in Windows, then try again.' }
      }
      return await printDocument(html, 'Refund Document', signal)
    } catch {
      return signal.aborted ? obsoletePrint : { status: 'error', message: 'The Refund document could not be printed. The Refund remains recorded.' }
    }
  }))
  const registerReport = (channel: string, title: 'Daily Reading' | 'Cashier Report', render: (value: unknown, now: Date) => string | null) => {
    ipcMain.handle(channel, (event, value: unknown) => withPrintJob(event.sender.id, async (now, signal) => {
      const html = render(value, now)
      if (!html) return { status: 'error', message: `${title} data is invalid. Reload the report and try again.` }
      try {
        if ((await event.sender.getPrintersAsync()).length === 0) {
          return { status: 'error', message: 'No printer found. Add or reconnect a printer in Windows, then try again.' }
        }
        return await printDocument(html, title, signal)
      } catch {
        return { status: 'error', message: 'Unable to check Windows printers. Check printer setup and try again.' }
      }
    }))
  }
  ipcMain.handle(CREDIT_MONITORING_PRINT, (event, filters: unknown, token: unknown) => withPrintJob(event.sender.id, async (now, signal) => {
    if (!filters || typeof filters !== 'object' || typeof token !== 'string' || !/^[\w|.-]+$/.test(token)) {
      return { status: 'error', message: 'Sign in to print Credit Monitoring.' }
    }
    try {
      const url = new URL(`${creditApiBase.trim().replace(/\/+$/, '')}/api/credit-monitoring/print`)
      for (const key of ['search', 'from_date', 'to_date', 'customer_sort', 'status']) {
        const value = (filters as Record<string, unknown>)[key]
        if (typeof value === 'string' && value) url.searchParams.set(key, value)
      }
      const response = await fetch(url, {
        headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
        redirect: 'error',
        signal: AbortSignal.any([signal, AbortSignal.timeout(30_000)])
      })
      if (signal.aborted) return obsoletePrint
      if (!response.ok) {
        return { status: 'error', message: 'Credit Monitoring could not be loaded for printing. Check your filters and session.' }
      }
      const printers = await event.sender.getPrintersAsync()
      if (printers.length === 0) return { status: 'error', message: 'No printer found. Add or reconnect a printer in Windows, then try again.' }
      const html = creditMonitoringDocument(await response.json(), now)
      return html
        ? await printDocument(html, 'Credit Monitoring Report', signal)
        : { status: 'error', message: 'Credit Monitoring print data is invalid.' }
    } catch {
      return signal.aborted ? obsoletePrint : { status: 'error', message: 'Credit Monitoring could not be printed. Check the server and printer connection.' }
    }
  }))
  registerReport(DAILY_READING_PRINT, 'Daily Reading', dailyReadingDocument)
  registerReport(CASHIER_REPORT_PRINT, 'Cashier Report', cashierReportDocument)
}
