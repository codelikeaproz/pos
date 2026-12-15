import { apiRequest } from './apiClient'
import type { PayoutIntent, RefundDetail, RefundEligibility, RefundIntent, RefundPreview, RefundRecord, RefundSelection } from '../types/refund'

const orderPath = (id: number) => '/api/orders/' + id
const refundPath = (id: number) => '/api/refunds/' + id

export async function loadRefundEligibility(orderId: number, signal?: AbortSignal): Promise<RefundEligibility> {
  return (await apiRequest<{ data: RefundEligibility }>(orderPath(orderId) + '/refund-eligibility', { signal })).data
}

export async function previewRefund(orderId: number, body: RefundSelection, signal: AbortSignal): Promise<RefundPreview> {
  return (await apiRequest<{ data: RefundPreview }>(orderPath(orderId) + '/refund-preview', { method: 'POST', body, signal })).data
}

export function loadRefundHistory(orderId: number, page: number, signal: AbortSignal) {
  return apiRequest<{ data: RefundRecord[]; meta: { current_page: number; last_page: number; total: number } }>(
    orderPath(orderId) + '/refunds?page=' + page, { signal }
  )
}

export async function loadRefundDetail(refundId: number, signal?: AbortSignal): Promise<RefundDetail> {
  return (await apiRequest<{ data: RefundDetail }>(refundPath(refundId), { signal })).data
}

export async function postRefund(orderId: number, body: RefundIntent): Promise<RefundDetail> {
  return (await apiRequest<{ data: RefundDetail }>(orderPath(orderId) + '/refunds', { method: 'POST', body })).data
}

export async function confirmRefundPayout(refundId: number, body: PayoutIntent): Promise<RefundDetail> {
  return (await apiRequest<{ data: RefundDetail }>(refundPath(refundId) + '/confirm-payout', { method: 'POST', body })).data
}
export function loadPendingRefundPayouts(page: number, search: string, stationId: string, signal: AbortSignal) {
  const params = new URLSearchParams({ page: String(page), search })
  if (stationId) params.set('station_id', stationId)
  return apiRequest<{ data: RefundRecord[]; meta: { current_page: number; last_page: number; total: number } }>(
    '/api/refunds/pending-payouts?' + params, { signal }
  )
}
