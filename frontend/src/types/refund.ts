export type RefundFunding = 'UNREMITTED_CASH' | 'ACCOUNTING_REFUND_FUNDS'
export type RefundStatus = 'NOT_REFUNDED' | 'PARTIALLY_REFUNDED' | 'FULLY_REFUNDED'

export type RefundLine = {
  order_item_id: number
  item_code: string
  item_name: string
  unit: string
  original_quantity: number
  remaining_quantity: number
  historical_unit_price_cents: number
  restock_block?: string | null
}

export type RefundEligibility = {
  refund_status: RefundStatus
  technical_eligible: boolean
  can_post: boolean
  posting_message: string | null
  original_net_cents: number
  remaining_cents: number
  voided_cents: number
  previous_refunds_cents: number
  debt_only_available_cents: number
  cash_testing_available_cents: number
  accounting_funded_testing_available_cents: number
  restock_testing_enabled: boolean
  lines: RefundLine[]
}

export type RefundSelection = {
  scope: 'FULL' | 'PARTIAL'
  items: Array<{ order_item_id: number; quantity?: string; restock_quantity?: string }>
}

export type RefundPreview = {
  preview_token: string
  gross_cents: number
  discount_cents: number
  refund_cents: number
  remaining_economic_cents: number
  receivable_cents: number
  cash_component_cents: number
  remaining_outstanding_cents: number
  funding_source: RefundFunding | null
  lines: Array<{
    order_item_id: number
    item_name_snapshot: string
    unit_snapshot: string
    historical_unit_price_cents: number
    refunded_quantity: string
    restock_quantity: string
    net_cents: number
  }>
}

export type RefundIntent = RefundSelection & { idempotency_key: string; reason: string; preview_token: string }
export type PayoutIntent = { idempotency_key: string; handover_reference: string }

export type RefundRecord = {
  id: number
  status: 'POSTED'
  order_id: number
  refund_number: string
  order_number: string
  or_number: string | null
  ordered_at: string
  station_name: string
  payment_method: 'cash' | 'credit'
  transaction_type: 'SALE' | 'MISC'
  misc_reference_number: string | null
  cashier_name?: string
  processor_name: string
  refunded_at: string
  reason: string
  refund_amount: string
  receivable_adjustment_amount: string
  cash_refund_amount: string
  payout: {
    id: number | null
    status: 'NOT_REQUIRED' | 'PENDING_PAYOUT' | 'PAID_OUT' | 'UNRECORDED'
    funding_source: RefundFunding | null
    pending_amount: string
    confirmed_amount: string
    paid_by_name: string | null
    paid_at: string | null
    handover_reference: string | null
    can_confirm: boolean
  }
}

export type RefundDetail = RefundRecord & {
  gross_amount: string
  discount_amount: string
  items: Array<{
    order_item_id: number
    item_code_snapshot: string
    item_name_snapshot: string
    unit_snapshot: string
    refunded_quantity: string
    historical_unit_price: string
    gross_refund_amount: string
    allocated_discount_amount: string
    refund_amount: string
    restock_quantity: string
    non_restocked_quantity: string
    inventory_movement_id: number | null
  }>
}
