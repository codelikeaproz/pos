import { contextBridge, ipcRenderer } from 'electron'
import { APP_GET_INFO, CASH_DRAWER_OPEN, CASHIER_REPORT_PRINT, DAILY_READING_PRINT, PRINTERS_GET, RECEIPT_PRINT } from './ipc/channels'
import type { CashierReportData } from '../src/types/cashierReport'
import type { DailyReadingPrintData } from '../src/types/dailyReading'
import type { AppInfo } from './ipc/app'
import type { CashDrawerResult } from './ipc/cashDrawer'
import type { PrintResult, ReceiptPrintData } from './ipc/printing'

export type ElectronAPI = {
  getAppInfo: () => Promise<AppInfo>
  openCashDrawer: () => Promise<CashDrawerResult>
  getPrinters: () => Promise<Array<{ name: string; displayName: string; description: string }>>
  printReceipt: (receipt: ReceiptPrintData) => Promise<PrintResult>
  printDailyReading: (data: DailyReadingPrintData) => Promise<PrintResult>
  printCashierReport: (data: CashierReportData) => Promise<PrintResult>
}

const electronAPI: ElectronAPI = {
  getAppInfo: (): Promise<AppInfo> => ipcRenderer.invoke(APP_GET_INFO),
  openCashDrawer: () => ipcRenderer.invoke(CASH_DRAWER_OPEN),
  getPrinters: () => ipcRenderer.invoke(PRINTERS_GET),
  printReceipt: (receipt) => ipcRenderer.invoke(RECEIPT_PRINT, receipt),
  printDailyReading: (data) => ipcRenderer.invoke(DAILY_READING_PRINT, data),
  printCashierReport: (data) => ipcRenderer.invoke(CASHIER_REPORT_PRINT, data)
}

contextBridge.exposeInMainWorld('electronAPI', electronAPI)
