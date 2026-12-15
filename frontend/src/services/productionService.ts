import type { DateRangePaginationMeta } from '../types/pagination'
import { apiRequest } from './apiClient'
import type { Production, ProductionList, ProductionOptions } from '../types/production'

export async function loadProductions(search: string, stationId: string, page: number, perPage: number, signal?: AbortSignal, filters?: { status: string; from: string; to: string }): Promise<ProductionList> {
  const params = new URLSearchParams({ page: String(page), per_page: String(perPage) })
  if (search) params.set('search', search)
  for (const [key, value] of Object.entries(filters ?? {})) if (value) params.set(key, value)
  if (stationId) params.set('station_id', stationId)
  const result = await apiRequest<{ data: Production[]; meta: DateRangePaginationMeta }>(`/api/productions?${params}`, { signal })
  return { productions: result.data, currentPage: result.meta.current_page, lastPage: result.meta.last_page, total: result.meta.total, matchingRange: result.meta.date_range }
}

export async function loadProductionOptions(_stationId: string, search: string, signal?: AbortSignal): Promise<ProductionOptions> {
  const params = new URLSearchParams()
  if (search) params.set('item_search', search)
  return apiRequest(`/api/production-options?${params}`, { signal })
}

export async function loadProduction(id: number, signal?: AbortSignal): Promise<Production> {
  const result = await apiRequest<{ production: Production }>(`/api/productions/${id}`, { signal })
  return result.production
}

export async function updateProduction(id: number, stationId: number, productionDate: string, productionNote: string, items: Array<{ itemId: number; quantity: string }>, draftRevision: number): Promise<Production> {
  const result = await apiRequest<{ production: Production }>(`/api/productions/${id}`, { method: 'PUT', body: { stationId, productionDate, productionNote: productionNote || null, items, draftRevision } })
  return result.production
}

export async function createProduction(stationId: number, productionDate: string, productionNote: string, items: Array<{ itemId: number; quantity: string }>): Promise<Production> {
  const result = await apiRequest<{ production: Production }>('/api/productions', { method: 'POST', body: { stationId, productionDate, productionNote: productionNote || null, items } })
  return result.production
}

export async function removeProductionDraft(id: number, draftRevision: number): Promise<void> {
  await apiRequest(`/api/productions/${id}`, { method: 'DELETE', body: { draftRevision } })
}

export async function submitProduction(id: number, draftRevision: number): Promise<{ production: Production; warning: string | null }> {
  return apiRequest(`/api/productions/${id}/submit`, { method: 'POST', body: { draftRevision } })
}

export async function confirmProduction(id: number, confirmationNote: string, items: Array<{ id: number; quantityConfirmed: string; confirmationNote: string }>): Promise<Production> {
  return (await apiRequest<{ production: Production }>(`/api/productions/${id}/confirm`, { method: 'POST', body: { confirmationNote: confirmationNote || null, items } })).production
}
