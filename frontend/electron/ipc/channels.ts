export const APP_GET_INFO = 'app:getInfo' as const
export const CASH_DRAWER_OPEN = 'cashDrawer:open' as const
export const PRINTERS_GET = 'printers:get' as const
export const RECEIPT_PRINT = 'receipt:print' as const
export const REFUND_PRINT = 'refund:print' as const
export const DAILY_READING_PRINT = 'dailyReading:print' as const
export const CASHIER_REPORT_PRINT = 'cashierReport:print' as const

export const CREDIT_MONITORING_PRINT = 'creditMonitoring:print' as const

export const PRINT_INVALIDATE = 'printing:invalidate' as const

export type AppIpcChannel = typeof APP_GET_INFO | typeof CASH_DRAWER_OPEN | typeof PRINTERS_GET | typeof RECEIPT_PRINT | typeof REFUND_PRINT | typeof DAILY_READING_PRINT | typeof CASHIER_REPORT_PRINT | typeof CREDIT_MONITORING_PRINT | typeof PRINT_INVALIDATE
