import { apiRequest } from './apiClient'
import type { NotificationList, OperationalNotification } from '../types/notification'

export async function loadNotifications(page: number, signal?: AbortSignal): Promise<NotificationList> {
  const result = await apiRequest<{ data: OperationalNotification[]; meta: { current_page: number; last_page: number; total: number }; unread: number }>(`/api/notifications?page=${page}&per_page=10`, { signal })
  return { notifications: result.data, currentPage: result.meta.current_page, lastPage: result.meta.last_page, total: result.meta.total, unread: result.unread }
}

export async function markNotificationRead(id: number): Promise<void> {
  await apiRequest(`/api/notifications/${id}/read`, { method: 'PATCH' })
  window.dispatchEvent(new Event('notifications-read'))
}

export async function markAllNotificationsRead(): Promise<void> {
  await apiRequest('/api/notifications/read-all', { method: 'PATCH' })
  window.dispatchEvent(new Event('notifications-read'))
}
