export type OperationalNotification = {
  id: number
  type: string
  title: string
  message: string
  related_entity_type: string | null
  related_entity_id: number | null
  read_at: string | null
  created_at: string
  production_status: string | null
}

export type NotificationList = { notifications: OperationalNotification[]; currentPage: number; lastPage: number; total: number; unread: number }
