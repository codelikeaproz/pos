import { apiRequest } from './apiClient'
import type { HeldCashRefundSummary } from './dashboardService'

export type AccountingSummary = HeldCashRefundSummary & {
  outstandingReceivables: string
  unremittedCashSales: string
  netCollectionsToday: string
  netCollectionsThisMonth: string
  creditPayoutsToday: string
  creditPayoutsThisMonth: string
  remittedCashPayoutsThisMonth: string
  unremittedCashPayoutsThisMonth: string
  cashObligationsThisMonth: string
  pendingPayoutAmount: string
  pendingPayoutCount: number
  cashRefundsThisMonth: string
  pendingCashRefundAmount: string
  pendingCashRefundCount: number
  collectionsToday: string
  collectionsThisMonth: string
  customersWithOutstandingBalance: number
}

export function loadAccountingDashboard(signal?: AbortSignal): Promise<{ summary: AccountingSummary }> {
  return apiRequest('/api/accounting-dashboard', { signal })
}
