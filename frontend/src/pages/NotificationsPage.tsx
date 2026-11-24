import { useCallback, useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { LoadingState } from '../components/feedback/LoadingState'
import { Button } from '../components/ui/Button'
import { Pagination } from '../components/ui/Pagination'
import { formatManilaDateTime } from '../lib/dateTime'
import { loadNotifications, markNotificationRead } from '../services/notificationService'
import type { NotificationList } from '../types/notification'

const EMPTY: NotificationList = { notifications: [], currentPage: 1, lastPage: 1, total: 0, unread: 0 }

export function NotificationsPage() {
  const navigate = useNavigate()
  const [list, setList] = useState(EMPTY)
  const [page, setPage] = useState(1)
  const [loading, setLoading] = useState(true)
  const refresh = useCallback(async (signal?: AbortSignal) => { setLoading(true); try { setList(await loadNotifications(page, signal)) } finally { if (!signal?.aborted) setLoading(false) } }, [page])
  useEffect(() => { const controller = new AbortController(); void refresh(controller.signal); return () => controller.abort() }, [refresh])
  async function open(id: number, relatedId: number | null) { await markNotificationRead(id); if (relatedId) navigate(`/item-deliveries?delivery=${relatedId}`); else await refresh() }

  return <section className="page"><header className="page__header"><div><h1 className="page__title">Notifications</h1><p className="page__description">{list.unread} unread Delivery notification{list.unread === 1 ? '' : 's'}.</p></div></header>
    {loading ? <LoadingState label="Loading notifications…" /> : <div className="notification-list">{list.notifications.map((notice) => <article key={notice.id} className={`pos-panel${notice.read_at ? '' : ' is-unread'}`}><div><h2>{notice.title}</h2><p>{notice.message}</p><small>{formatManilaDateTime(notice.created_at)}</small></div><Button variant="outline" onClick={() => void open(notice.id, notice.related_entity_id)}>View Delivery</Button></article>)}{list.notifications.length === 0 ? <p>No notifications found.</p> : null}</div>}
    <Pagination currentPage={list.currentPage} lastPage={list.lastPage} label="Notification" onPageChange={setPage} />
  </section>
}
