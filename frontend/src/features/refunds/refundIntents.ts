import type { PayoutIntent, RefundIntent } from '../../types/refund'

export const pendingRefunds = new Map<number, RefundIntent>()
export const pendingPayouts = new Map<number, PayoutIntent>()

export function clearRefundIntents(): void {
  pendingRefunds.clear()
  pendingPayouts.clear()
}
