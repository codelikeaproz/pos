import type { MatchingDateRange } from './pagination'

export type CreditOrder = {
  id: number
  orderNumber: string
  orNumber: string | null
  orderedAt: string
  customer: { id: number; name: string; employeeNumber: string | null } | null
  paymentMethod: 'credit'
  transactionType: 'SALE' | 'MISC'
  station: { id: number; name: string }
  cashier: { id: number; name: string }
  totalAmount: string
  voidAmount: string
  netAmount: string
  totalPaid: string
  outstandingBalance: string
  adjustedCreditAmount: string
  receivableAdjustmentAmount: string
  confirmedCashReturned: string
  pendingCashPayout: string
  status: 'UNPAID' | 'PARTIALLY_PAID' | 'PAID' | 'VOIDED' | 'REFUNDED'
  ageDays: number
  payments?: Array<{ id: number; paymentNumber: string; amount: string; paidAt: string; description: string | null; recordedBy: { id: number; name: string } }>
}
export type CreditReconciliation = {
  creditAmount: string
  totalPaid: string
  receivableReductions: string
  outstanding: string
  confirmedCashReturned: string
  pendingCashPayout: string
}

export const creditReconciliationLabels = {
  creditAmount: 'Total Credit Amount',
  totalPaid: 'Total Payments Received',
  outstanding: 'Total Outstanding',
  receivableReductions: 'Historical Refund Debt Reduction',
  confirmedCashReturned: 'Historical Cash Returned',
  pendingCashPayout: 'Historical Pending Cash Payout'
} satisfies Record<keyof CreditReconciliation, string>

export function creditSummaryRows(reconciliation: CreditReconciliation) {
  const primary = ['creditAmount', 'totalPaid', 'outstanding'] as const
  const historical = ['receivableReductions', 'confirmedCashReturned', 'pendingCashPayout'] as const
  const row = (key: keyof CreditReconciliation) => ({
    label: creditReconciliationLabels[key], amount: reconciliation[key]
  })
  return { primary: primary.map(row), historical: historical.filter((key) => Number(reconciliation[key]) > 0).map(row) }
}

export type CreditMonitoringList = {
  orders: CreditOrder[]
  currentPage: number
  lastPage: number
  total: number
  matchingRange?: MatchingDateRange
  totalOutstanding: string
  reconciliation?: CreditReconciliation
}

export type CreditMonitoringPrintFilters = {
  search: string
  from_date: string
  to_date: string
  customer_sort: 'asc' | 'desc' | ''
  status: string
}

export type CreditMonitoringPrintRow = Pick<CreditOrder,
  'orNumber' | 'transactionType' | 'orderedAt' | 'totalAmount' | 'totalPaid' | 'outstandingBalance' | 'ageDays' | 'status'
> & { stationName: string; customerName: string | null }

export type CreditMonitoringPrintData = {
  stationName: string
  fromDate: string | null
  toDate: string | null
  rows: CreditMonitoringPrintRow[]
  totalOutstanding: string
  reconciliation?: CreditReconciliation
}
