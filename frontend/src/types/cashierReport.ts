export type CashierReportPeriod = 'today' | 'yesterday' | 'this_week' | 'this_month' | 'custom'
export type CashierReportItem = {
  itemCode: string
  itemName: string
  quantity: string
  unit: string
  unitPrice: string
  amount: string
}
export type CashierReportGroup = {
  cashier: { id: number; name: string }
  items: CashierReportItem[]
  subtotal: string
  seniorDiscountTotal: string
  total: string
}
export type CashierReportData = {
  filters: { period: CashierReportPeriod; from: string; to: string; stationId: number | null }
  stations: Array<{ id: number; name: string }>
  cashiers: CashierReportGroup[]
  cashierOptions?: Array<{ id: number; name: string }>
}
