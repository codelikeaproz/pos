import { apiRequest } from './apiClient'

export type AccountingSummary = {
  outstandingReceivables: string
  unremittedCashSales: string
  collectionsToday: string
  collectionsThisMonth: string
  customersWithOutstandingBalance: number
}

export function loadAccountingDashboard(signal?: AbortSignal): Promise<{ summary: AccountingSummary }> {
  return apiRequest('/api/accounting-dashboard', { signal })
}
