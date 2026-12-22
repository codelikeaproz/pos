import { contextBridge, ipcRenderer } from 'electron'
import { APP_GET_INFO, APP_OPEN_MENU, CASH_DRAWER_OPEN, CASHIER_REPORT_PRINT, CREDIT_MONITORING_PRINT, DAILY_READING_PRINT, PRINTERS_GET, PRINT_INVALIDATE, RECEIPT_PRINT, REFUND_PRINT } from './ipc/channels'
import type { CashierReportData } from '../src/types/cashierReport'
import type { DailyReadingPrintData } from '../src/types/dailyReading'
import type { CreditMonitoringPrintFilters } from '../src/types/creditMonitoring'
import type { AppInfo } from './ipc/app'
import type { CashDrawerResult } from './ipc/cashDrawer'
import type { PrintResult, ReceiptPrintData } from './ipc/printing'

export type ElectronAPI = {
  openDesktopMenu?: (menu: string, x: number, y: number) => Promise<void>
  getAppInfo: () => Promise<AppInfo>
  openCashDrawer: () => Promise<CashDrawerResult>
  invalidatePendingPrints: () => void
  getPrinters: () => Promise<Array<{ name: string; displayName: string; description: string }>>
  printReceipt: (receipt: ReceiptPrintData) => Promise<PrintResult>
  printRefund: (refundId: number, token: string) => Promise<PrintResult>
  printDailyReading: (data: DailyReadingPrintData) => Promise<PrintResult>
  printCashierReport: (data: CashierReportData) => Promise<PrintResult>
  printCreditMonitoring: (filters: CreditMonitoringPrintFilters, token: string) => Promise<PrintResult>
}

const electronAPI: ElectronAPI = {
  ...(process.platform === 'win32' ? { openDesktopMenu: (menu, x, y) => ipcRenderer.invoke(APP_OPEN_MENU, menu, x, y) } : {}),
  getAppInfo: (): Promise<AppInfo> => ipcRenderer.invoke(APP_GET_INFO),
  openCashDrawer: () => ipcRenderer.invoke(CASH_DRAWER_OPEN),
  invalidatePendingPrints: () => ipcRenderer.send(PRINT_INVALIDATE),
  getPrinters: () => ipcRenderer.invoke(PRINTERS_GET),
  printReceipt: (receipt) => ipcRenderer.invoke(RECEIPT_PRINT, receipt),
  printRefund: (refundId, token) => ipcRenderer.invoke(REFUND_PRINT, refundId, token),
  printDailyReading: (data) => ipcRenderer.invoke(DAILY_READING_PRINT, data),
  printCashierReport: (data) => ipcRenderer.invoke(CASHIER_REPORT_PRINT, data),
  printCreditMonitoring: (filters, token) => ipcRenderer.invoke(CREDIT_MONITORING_PRINT, filters, token)
}

contextBridge.exposeInMainWorld('electronAPI', electronAPI)
