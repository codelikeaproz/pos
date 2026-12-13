import type { RefundRecord } from './refund'
import type { OrderHistoryRow, OrderParty } from './order'

export type SalesReportPeriod = 'today' | 'yesterday' | 'this_week' | 'this_month' | 'custom'
export type SalesReportData = {
  filters: { period: SalesReportPeriod; from: string; to: string }
  stations: OrderParty[]
  summary: { payoutsConfirmedInPeriod: string; netEconomicSales: string; economicRefunds: string; refundCount: number; refundReceivableReductions: string; refundCashObligations: string; refundCashConfirmed: string; refundCashPending: string; totalSales: string; cashProductSales: string; customerReceivableSales: string; miscSales: string; voidSales: string; transactions: number; seniorDiscounts: string }
  refunds: { data: RefundRecord[]; meta: { current_page: number; last_page: number; total: number } }
  orders: { data: OrderHistoryRow[]; meta: { current_page: number; last_page: number; total: number } }
}
