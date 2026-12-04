import { apiRequest } from './apiClient'
import type { PriceList, PriceOptions, PriceRecord } from '../types/price'

type PaginatedPrices = {
  data: PriceRecord[]
  meta: { current_page: number; last_page: number; total: number }
}

export async function loadPrices(search: string, stationId: string, page: number, perPage: number, signal?: AbortSignal, statusSort: '' | 'asc' | 'desc' = ''): Promise<PriceList> {
  const params = new URLSearchParams({ page: String(page), per_page: String(perPage) })
  if (statusSort) params.set('status_sort', statusSort)
  if (search) params.set('search', search)
  if (stationId) params.set('station_id', stationId)
  const result = await apiRequest<PaginatedPrices>(`/api/prices?${params}`, { signal })
  return { prices: result.data, currentPage: result.meta.current_page, lastPage: result.meta.last_page, total: result.meta.total }
}

export async function loadPriceItemOptions(search: string, stationId: string, signal?: AbortSignal): Promise<PriceOptions> {
  const params = new URLSearchParams()
  if (search) params.set('search', search)
  if (stationId) params.set('station_id', stationId)
  return apiRequest<PriceOptions>(`/api/price-item-options?${params}`, { signal })
}

export function addPrice(stationId: number | null, itemId: number, amount: string): Promise<{ message: string; price: PriceRecord }> {
  return apiRequest('/api/prices', { method: 'POST', body: { station_id: stationId, item_id: itemId, amount } })
}

export function activatePrice(id: number): Promise<{ message: string; price: PriceRecord }> {
  return apiRequest(`/api/prices/${id}/activate`, { method: 'POST' })
}
