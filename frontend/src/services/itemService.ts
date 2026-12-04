import type { Item, ItemInput, ItemList } from '../types/item'
import { apiRequest } from './apiClient'

type PaginatedItemsResponse = {
  data: Item[]
  meta: { current_page: number; last_page: number; total: number; used_units?: string[] }
}

type ItemResponse = { message: string; item: Item }

export async function loadItems(search: string, page: number, perPage: number, signal?: AbortSignal, statusSort: '' | 'asc' | 'desc' = ''): Promise<ItemList> {
  const params = new URLSearchParams({ page: String(page), per_page: String(perPage) })
  if (statusSort) params.set('status_sort', statusSort)
  if (search.trim()) params.set('search', search.trim())
  const response = await apiRequest<PaginatedItemsResponse>(`/api/items?${params.toString()}`, { signal })
  return {
    items: response.data,
    currentPage: response.meta.current_page,
    lastPage: response.meta.last_page,
    total: response.meta.total,
    usedUnits: response.meta.used_units ?? [],
  }
}

export function createItem(input: ItemInput): Promise<ItemResponse> {
  return apiRequest('/api/items', { method: 'POST', body: input })
}

export async function loadItem(id: number, stationId?: number): Promise<Item> {
  const scope = stationId === undefined ? '' : `?shortcut_station_id=${stationId}`
  return (await apiRequest<{ item: Item }>(`/api/items/${id}${scope}`)).item
}

export function updateItem(id: number, input: ItemInput): Promise<ItemResponse> {
  return apiRequest(`/api/items/${id}`, { method: 'PUT', body: input })
}

export function approveItem(id: number): Promise<ItemResponse> {
  return apiRequest(`/api/items/${id}/approve`, { method: 'POST' })
}

export function deleteItem(id: number): Promise<{ message: string }> {
  return apiRequest(`/api/items/${id}`, { method: 'DELETE' })
}
