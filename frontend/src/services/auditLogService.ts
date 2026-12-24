import { apiRequest, downloadApiFile } from './apiClient'

export type AuditLog = {
  id: number
  dateTime: string
  employee: string
  role: string | null
  station: string | null
  category: string | null
  activity: string
  reference: string | null
  summary: string
}

export type AuditField = { label: string; before: string | null; after: string | null; money: boolean }
export type AuditDetail = AuditLog & { fields: AuditField[]; context: AuditField[]; items: AuditField[][] }
type AuditOption = { id: number; name: string }
export type AuditList = {
  data: AuditLog[]
  meta: { total: number; current_page: number; last_page: number }
  employees: AuditOption[]
  stations: AuditOption[]
  activities: { id: string; name: string }[]
}

export type AuditFilters = {
  from: string
  to: string
  search: string
  category?: string
  activity?: string
  user_id?: string
  station_id: string
}

function parameters(filters: AuditFilters) {
  return new URLSearchParams(Object.entries(filters).filter(([, value]) => Boolean(value)))
}

export function loadAuditLogs(filters: AuditFilters, page: number, size: number, signal: AbortSignal) {
  const query = parameters(filters)
  query.set('page', String(page))
  query.set('per_page', String(size))
  return apiRequest<AuditList>(`/api/audit-logs?${query}`, { signal })
}

export async function loadAuditDetail(id: number, signal: AbortSignal) {
  const response = await apiRequest<{ data: AuditDetail }>(`/api/audit-logs/${id}`, { signal })
  return response.data
}

export function exportAuditLogs(filters: AuditFilters, signal: AbortSignal) {
  return downloadApiFile(`/api/audit-logs/export?${parameters(filters)}`, signal)
}
