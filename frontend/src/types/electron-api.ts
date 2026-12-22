export type AppInfo = {
  name: string
  version: string
  platform: string
}

export type DesktopMenu = 'File' | 'Edit' | 'View' | 'Window'

export type ElectronAPI = {
  openDesktopMenu?: (menu: DesktopMenu, x: number, y: number) => Promise<void>
  getAppInfo: () => Promise<AppInfo>
  openCashDrawer: () => Promise<{ status: 'success' | 'not_configured' | 'device_not_found' | 'controller_offline' | 'unsupported' | 'error'; message: string }>
  invalidatePendingPrints: () => void
  getPrinters: () => Promise<Array<{ name: string; displayName: string; description: string }>>
  printReceipt: (receipt: import('./pos').CheckoutOrder) => Promise<{ status: 'success' | 'cancelled' | 'error'; message: string }>
  printRefund: (refundId: number, token: string) => Promise<{ status: 'success' | 'cancelled' | 'error'; message: string }>
  printDailyReading: (data: import('./dailyReading').DailyReadingPrintData) => Promise<{ status: 'success' | 'cancelled' | 'error'; message: string }>
  printCreditMonitoring: (filters: import('./creditMonitoring').CreditMonitoringPrintFilters, token: string) => Promise<{ status: 'success' | 'cancelled' | 'error'; message: string }>
  printCashierReport: (data: import('./cashierReport').CashierReportData) => Promise<{ status: 'success' | 'cancelled' | 'error'; message: string }>
}
