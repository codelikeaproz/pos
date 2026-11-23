import { apiRequest } from './apiClient'
import type { OrderDetail, OrderHistoryRow } from '../types/order'

export async function loadMiscOrders(search: string, page: number, perPage: number, signal?: AbortSignal): Promise<{ orders: OrderHistoryRow[]; currentPage: number; lastPage: number; total: number }> {
  const params = new URLSearchParams({ search, page: String(page), per_page: String(perPage) })
  const response = await apiRequest<{ data: OrderHistoryRow[]; meta: { current_page: number; last_page: number; total: number } }>(`/api/misc-orders?${params}`, { signal })
  return { orders: response.data, currentPage: response.meta.current_page, lastPage: response.meta.last_page, total: response.meta.total }
}

export async function loadMiscOrder(id: number, signal?: AbortSignal): Promise<OrderDetail> {
  return (await apiRequest<{ order: OrderDetail }>(`/api/misc-orders/${id}`, { signal })).order
}
