import { formatQuantity, quantityToHundredths } from '../../lib/posCalculations'
import type { RefundEligibility, RefundSelection } from '../../types/refund'

export function quantityError(units: bigint | null, limit: bigint, field: 'refund' | 'restock'): string | undefined {
  if (units === null) return 'Enter a quantity with up to two decimal places.'
  if (units <= limit) return undefined
  const maximum = formatQuantity((Number(limit) / 100).toFixed(2))
  return field === 'refund'
    ? `Maximum refundable quantity is ${maximum}.`
    : `Restock cannot exceed Refund Qty (${maximum}).`
}

export function buildSelection(eligibility: RefundEligibility | null, scope: RefundSelection['scope'], selected: Record<number, string>, restock: Record<number, string>): RefundSelection | null {
  if (!eligibility?.can_post) return null
  const items: RefundSelection['items'] = []
  for (const line of eligibility.lines) {
    if (line.remaining_quantity === 0) continue
    const quantity = scope === 'FULL' ? (line.remaining_quantity / 100).toFixed(2) : selected[line.order_item_id]?.trim() || '0'
    const refundUnits = quantityToHundredths(quantity)
    if (refundUnits === null || quantityError(refundUnits, BigInt(line.remaining_quantity), 'refund')) return null
    const restoration = eligibility.restock_testing_enabled && !line.restock_block ? restock[line.order_item_id]?.trim() || '0' : '0'
    const restockUnits = quantityToHundredths(restoration)
    if (restockUnits === null || quantityError(restockUnits, refundUnits, 'restock')) return null
    if (refundUnits === 0n) continue
    if (scope === 'PARTIAL') items.push({ order_item_id: line.order_item_id, quantity, restock_quantity: restoration })
    else if (restockUnits > 0n) items.push({ order_item_id: line.order_item_id, restock_quantity: restoration })
  }
  return (scope === 'FULL' ? eligibility.lines.some((line) => line.remaining_quantity > 0) : items.length > 0)
    ? { scope, items } : null
}
