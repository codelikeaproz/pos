import type { MatchingDateRange } from './pagination'

export type OrderParty = { id: number; name: string }
export type OrderStatus = 'COMPLETED' | 'PARTIALLY_VOIDED' | 'VOIDED'
export type OrderHistoryRow = { id: number; transactionType: 'SALE' | 'MISC'; orderNumber: string | null; orNumber: string | null; orderedAt: string; station: OrderParty; cashier: OrderParty; customer: OrderParty | null; paymentMethod: string; miscReferenceNumber: string | null; miscPayerName: string | null; miscDescription: string | null; status: OrderStatus; discountAmount: string; totalAmount: string; voidAmount: string; netAmount: string; remittedAt: string | null }
export type OrderHistoryList = { orders: OrderHistoryRow[]; currentPage: number; lastPage: number; total: number; matchingRange?: MatchingDateRange }
export type OrderDetail = OrderHistoryRow & {
  hasRefunds: boolean
  refundAmount: string
  remainingEconomicAmount: string
  refundStatus: import('./refund').RefundStatus
  transactionType: 'SALE' | 'MISC'
  miscReferenceNumber: string | null
  miscPayerName: string | null
  miscDescription: string | null
  customer: OrderParty | null
  customerCount: number | null
  seniorCount: number | null
  seniorName: string | null
  seniorIdNumber: string | null
  status: OrderStatus
  subtotalAmount: string
  discountAmount: string
  taxStatusSnapshot: 'NON_VAT' | 'VAT_REGISTERED' | null
  vatRateSnapshot: string | null
  vatExemptSales: string | null
  cashReceived: string | null
  changeAmount: string | null
  voidedAt: string | null
  voidedBy: OrderParty | null
  voidReason: string | null
  voidAmount: string
  netAmount: string
  items: Array<{ orderItemId: number; itemId: number; itemCode: string; itemName: string; unit: string; quantity: string; unitPrice: string; subtotal: string; voidedQuantity: string; remainingQuantity: string; voids: Array<{ id: number; quantity: string; amount: string; reason: string; voidedAt: string; voidedBy: OrderParty }> }>
}
