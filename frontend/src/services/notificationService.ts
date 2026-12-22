import { ApiError, apiRequest } from './apiClient'
import { getAuthToken } from './authToken'
import type { NotificationList, OperationalNotification } from '../types/notification'

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

function isCount(value: unknown, minimum = 0): value is number {
  return typeof value === 'number' && Number.isSafeInteger(value) && value >= minimum
}

function invalidNotifications(): never {
  throw new ApiError('invalid', 'The server returned an invalid notification list.')
}

function readNotification(value: unknown): OperationalNotification {
  if (!isRecord(value) || !isCount(value.id, 1) || typeof value.type !== 'string' ||
    typeof value.title !== 'string' || typeof value.message !== 'string' ||
    typeof value.created_at !== 'string' || !Number.isFinite(Date.parse(value.created_at)) ||
    (value.read_at != null && typeof value.read_at !== 'string') ||
    (value.related_entity_id != null && !isCount(value.related_entity_id, 1)) ||
    (value.related_entity_type != null && typeof value.related_entity_type !== 'string') ||
    (value.production_status != null && typeof value.production_status !== 'string')) invalidNotifications()

  return {
    id: value.id,
    type: value.type,
    title: value.title,
    message: value.message,
    related_entity_type: value.related_entity_type ?? null,
    related_entity_id: value.related_entity_id ?? null,
    read_at: value.read_at ?? null,
    created_at: value.created_at,
    production_status: value.production_status ?? null
  }
}

export async function loadNotifications(page: number, signal?: AbortSignal): Promise<NotificationList> {
  const result = await apiRequest<unknown>(`/api/notifications?page=${page}&per_page=10`, { signal })
  if (!isRecord(result) || !Array.isArray(result.data) || !isRecord(result.meta) ||
    !isCount(result.meta.current_page, 1) || !isCount(result.meta.last_page, 1) ||
    !isCount(result.meta.total) || !isCount(result.unread)) invalidNotifications()
  return { notifications: result.data.map(readNotification), currentPage: result.meta.current_page, lastPage: result.meta.last_page, total: result.meta.total, unread: result.unread }
}

export async function markNotificationRead(id: number): Promise<void> {
  await updateReadState(`/api/notifications/${id}/read`)
}

export async function markAllNotificationsRead(): Promise<void> {
  await updateReadState('/api/notifications/read-all')
}

async function updateReadState(path: string): Promise<void> {
  const token = getAuthToken()
  await apiRequest(path, { method: 'PATCH' })
  if (token && getAuthToken() === token) window.dispatchEvent(new Event('notifications-read'))
}
