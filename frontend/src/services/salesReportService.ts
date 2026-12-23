import { apiRequest, downloadApiFile } from './apiClient'
import type { OrderDetail } from '../types/order'
import type { SalesReportData, SalesReportPeriod } from '../types/salesReport'

export type SalesReportFilters = { period: SalesReportPeriod; from: string; to: string; stationId: string; paymentMethod: string; search: string; page: number; refundPage: number; refundPerPage: number; perPage: number }

export function loadSalesReport(filters: SalesReportFilters, signal?: AbortSignal): Promise<SalesReportData> {
  const params = new URLSearchParams({ period: filters.period, page: String(filters.page), per_page: String(filters.perPage), refund_page: String(filters.refundPage), refund_per_page: String(filters.refundPerPage) })
  if (filters.period === 'custom') { params.set('from', filters.from); params.set('to', filters.to) }
  if (filters.stationId) params.set('station_id', filters.stationId)
  if (filters.paymentMethod) params.set('payment_method', filters.paymentMethod)
  if (filters.search) params.set('search', filters.search)
  return apiRequest(`/api/reports/sales?${params}`, { signal })
}

export async function loadSalesReportDetail(orderId: number, signal?: AbortSignal): Promise<OrderDetail> {
  return (await apiRequest<{ order: OrderDetail }>(`/api/reports/sales/${orderId}`, { signal })).order
}

export function exportSalesReport(filters: Omit<SalesReportFilters, 'page' | 'perPage' | 'refundPage' | 'refundPerPage'>): Promise<void> {
  const params = new URLSearchParams({ period: filters.period })
  if (filters.period === 'custom') { params.set('from', filters.from); params.set('to', filters.to) }
  if (filters.stationId) params.set('station_id', filters.stationId)
  if (filters.paymentMethod) params.set('payment_method', filters.paymentMethod)
  if (filters.search) params.set('search', filters.search)
  return downloadApiFile(`/api/reports/sales/export?${params}`)
}
