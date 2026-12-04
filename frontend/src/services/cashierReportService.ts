import { apiRequest } from './apiClient'
import type { CashierReportData, CashierReportPeriod } from '../types/cashierReport'

export type CashierReportFilters = { period: CashierReportPeriod; from: string; to: string; stationId: string; cashierId?: string }

function parameters(filters: CashierReportFilters): URLSearchParams {
  const params = new URLSearchParams({ period: filters.period })
  if (filters.period === 'custom') { params.set('from', filters.from); params.set('to', filters.to) }
  if (filters.stationId) params.set('station_id', filters.stationId)
  if (filters.cashierId) params.set('cashier_id', filters.cashierId)
  return params
}

export function loadCashierReport(filters: CashierReportFilters, signal?: AbortSignal): Promise<CashierReportData> {
  return apiRequest(`/api/reports/cashiers?${parameters(filters)}`, { signal })
}
