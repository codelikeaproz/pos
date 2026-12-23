import { apiRequest } from './apiClient'
import type { OrderHistoryRow } from '../types/order'
import type { RefundRecord } from '../types/refund'

export type HeldCashRefundSummary = {
  heldCashOrderCount: number
  pendingHeldCashPayout: string
  cashHeldForPayout: string
}

export type DashboardData = {
  date: string
  stations: { id: number; name: string }[]
  summary: HeldCashRefundSummary & { salesBeforeRefunds: string; economicRefunds: string; refundCount: number; seniorDiscounts: string; voidSales: string; unremittedCashPayouts: string; sales: string; transactions: number; cash: string; credit: string; misc: string; activeCashiers?: number; pendingProduction: number; unremittedCash: string; lowStock: number; outOfStock: number }
  orders: { data: OrderHistoryRow[]; meta: { current_page: number; last_page: number; total: number } }
  refunds: { data: RefundRecord[]; meta: { current_page: number; last_page: number; total: number } }
}

export function loadDashboard(filters: { stationId: string; search: string; paymentMethod: string; page: number; perPage: number; refundPage: number; refundPerPage: number }, signal?: AbortSignal): Promise<DashboardData> {
  const params = new URLSearchParams({ page: String(filters.page), per_page: String(filters.perPage), refund_page: String(filters.refundPage), refund_per_page: String(filters.refundPerPage) })
  if (filters.search) params.set('search', filters.search)
  if (filters.stationId) params.set('station_id', filters.stationId)
  if (filters.paymentMethod) params.set('payment_method', filters.paymentMethod)
  return apiRequest<DashboardData>(`/api/dashboard?${params}`, { signal })
}
