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
  status: 'UNPAID' | 'PARTIALLY_PAID' | 'PAID' | 'VOIDED'
  ageDays: number
  payments?: Array<{ id: number; paymentNumber: string; amount: string; paidAt: string; description: string | null; recordedBy: { id: number; name: string } }>
}
export type CreditMonitoringList = {
  orders: CreditOrder[]
  currentPage: number
  lastPage: number
  total: number
  totalOutstanding: string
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
}
