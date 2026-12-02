export type OperationalNotification = {
  id: number
  type: string
  title: string
  message: string
  related_entity_type: string | null
  related_entity_id: number | null
  read_at: string | null
  created_at: string
  production_status: 'DRAFT' | 'PENDING_CONFIRMATION' | 'CONFIRMED' | 'CONFIRMED_WITH_VARIANCE' | null
}

export type NotificationList = { notifications: OperationalNotification[]; currentPage: number; lastPage: number; total: number; unread: number }
