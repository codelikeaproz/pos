import { formatPesoCents, formatQuantity } from '../../lib/posCalculations'
import { ApiError } from '../../services/apiClient'
import type { RefundFunding, RefundRecord, RefundStatus } from '../../types/refund'

export const refundStatusLabel: Record<Exclude<RefundStatus, 'NOT_REFUNDED'>, string> = {
  PARTIALLY_REFUNDED: 'Partially Refunded',
  FULLY_REFUNDED: 'Fully Refunded'
}

export const payoutLabel: Record<RefundRecord['payout']['status'], string> = {
  NOT_REQUIRED: 'Payout Not Required',
  PENDING_PAYOUT: 'Pending Payout',
  PAID_OUT: 'Paid Out',
  UNRECORDED: 'Payout Requires Review'
}

export const refundStatusTone = {
  PARTIALLY_REFUNDED: 'warning',
  FULLY_REFUNDED: 'success'
} as const

export function refundDocumentLabel(record: RefundRecord): string {
  return record.payout.status === 'PAID_OUT' || record.payout.status === 'NOT_REQUIRED'
    ? 'Print Refund Receipt' : 'Print Refund Record'
}

export const fundingLabel = (source: RefundFunding | null): string =>
  source === 'UNREMITTED_CASH' ? 'Unremitted Cash' : source === 'ACCOUNTING_REFUND_FUNDS' ? 'Accounting Refund Funds' : 'Not Required'

export const cents = (value: number): string => formatPesoCents(BigInt(value))
export const units = (value: number): string => formatQuantity((value / 100).toFixed(2))

export function uncertainWrite(error: unknown): boolean {
  return !(error instanceof ApiError) || error.kind !== 'http' || (error.status ?? 500) >= 500
}
