import type { DateRangePaginationMeta } from '../types/pagination'
import { apiRequest } from './apiClient'
import type { OrderDetail, OrderHistoryList, OrderHistoryRow } from '../types/order'

export async function loadMiscOrders(search: string, page: number, perPage: number, { fromDate, toDate }: { fromDate: string; toDate: string }, signal?: AbortSignal): Promise<OrderHistoryList> {
  const params = new URLSearchParams({ search, page: String(page), per_page: String(perPage) })
  if (fromDate) params.set('from_date', fromDate)
  if (toDate) params.set('to_date', toDate)
  const response = await apiRequest<{ data: OrderHistoryRow[]; meta: DateRangePaginationMeta }>(`/api/misc-orders?${params}`, { signal })
  return { orders: response.data, currentPage: response.meta.current_page, lastPage: response.meta.last_page, total: response.meta.total, matchingRange: response.meta.date_range }
}

export async function loadMiscOrder(id: number, signal?: AbortSignal): Promise<OrderDetail> {
  return (await apiRequest<{ order: OrderDetail }>(`/api/misc-orders/${id}`, { signal })).order
}
