import { useCallback, useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { LoadingState } from '../components/feedback/LoadingState'
import { Button } from '../components/ui/Button'
import { Badge } from '../components/ui/Badge'
import { Pagination } from '../components/ui/Pagination'
import { formatManilaDateTime } from '../lib/dateTime'
import { loadNotifications, markAllNotificationsRead, markNotificationRead } from '../services/notificationService'
import type { NotificationList } from '../types/notification'
import './notifications-page.css'

const EMPTY: NotificationList = { notifications: [], currentPage: 1, lastPage: 1, total: 0, unread: 0 }
const productionStatusLabel = (status: string | null) => status ? ({ DRAFT: 'Draft', PENDING_CONFIRMATION: 'Pending Confirmation', CONFIRMED: 'Confirmed', CONFIRMED_WITH_VARIANCE: 'Confirmed with Variance' }[status] ?? status) : null

export function NotificationsPage() {
  const navigate = useNavigate()
  const [list, setList] = useState(EMPTY)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(false)
  const active = useRef<AbortController | null>(null)
  const refresh = useCallback(async (signal: AbortSignal) => {
    setLoading(true)
    try {
      const result = await loadNotifications(page, signal)
      if (!signal.aborted) { setList(result); setError(false) }
    } catch {
      if (!signal.aborted) setError(true)
    } finally {
      if (!signal.aborted) setLoading(false)
    }
  }, [page])
  useEffect(() => {
    const controller = new AbortController()
    active.current = controller
    void refresh(controller.signal)
    return () => controller.abort()
  }, [refresh])
  async function updateReadState(id?: number, productionId?: number | null) {
    const signal = active.current?.signal
    if (!signal) return
    try {
      if (id === undefined) await markAllNotificationsRead()
      else await markNotificationRead(id)
      if (signal.aborted) return
      if (productionId) navigate(`/productions?production=${productionId}`)
      else await refresh(signal)
    } catch {
      if (!signal.aborted) setError(true)
    }
  }

  return <section className="page"><header className="page__header"><div><h1 className="page__title">Notifications</h1><p className="page__description">{list.unread} unread Production notification{list.unread === 1 ? '' : 's'}.</p></div><Button variant="outline" disabled={!list.unread} onClick={() => void updateReadState()}>Mark All as Read</Button></header>
    {error ? <p role="alert">Unable to update notifications. Please try again.</p> : null}
    {loading ? <LoadingState label="Loading notifications…" /> : <div className="notification-history">{list.notifications.map((notice) => <article key={notice.id} className={`notification-history__item${notice.read_at ? '' : ' is-unread'}`}><div><h2>{notice.title}</h2><div className="notification-history__badges"><Badge tone={notice.read_at ? 'neutral' : 'accent'}>{notice.read_at ? 'Read' : 'Unread'}</Badge>{notice.production_status ? <Badge tone={notice.production_status === 'PENDING_CONFIRMATION' ? 'warning' : 'success'}>{productionStatusLabel(notice.production_status)}</Badge> : null}</div><p>{notice.message}</p><small>{formatManilaDateTime(notice.created_at)}</small></div>{notice.production_status || !notice.read_at ? <Button onClick={() => void updateReadState(notice.id, notice.production_status ? notice.related_entity_id : null)}>{notice.production_status ? 'View Production' : 'Mark as Read'}</Button> : null}</article>)}{list.notifications.length === 0 ? <p>No notifications found.</p> : null}</div>}
    <Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Notification" onPageChange={setPage} />
  </section>
}
