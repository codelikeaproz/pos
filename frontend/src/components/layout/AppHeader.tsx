import { useCallback, useEffect, useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import logo from '../../assets/cmuhomestaylogo.webp'
import { Modal } from '../feedback/Modal'
import { Button } from '../ui/Button'
import { Badge } from '../ui/Badge'
import { useAuth } from '../../features/auth/AuthContext'
import { AppIcons, iconSize, iconStroke } from '../../lib/icons'
import { formatManilaDateTime } from '../../lib/dateTime'
import { loadNotifications, markNotificationRead } from '../../services/notificationService'
import type { NotificationList } from '../../types/notification'
import { SidebarProfileMenu } from './SidebarProfileMenu'
import './app-header.css'

const EMPTY_NOTIFICATIONS: NotificationList = { notifications: [], currentPage: 1, lastPage: 1, total: 0, unread: 0 }
const deliveryStatusLabel = (status: string | null) => status ? ({ DRAFT: 'Draft', PENDING_RECEIPT: 'Pending Receipt', RECEIVED: 'Received', RECEIVED_WITH_VARIANCE: 'Received with Variance' }[status] ?? status) : null

export function AppHeader() {
  const { currentUser, logout, updateProfile } = useAuth()
  const pathname = useLocation().pathname
  const navigate = useNavigate()
  const [notifications, setNotifications] = useState(EMPTY_NOTIFICATIONS)
  const [notificationOpen, setNotificationOpen] = useState(false)
  const hasNotifications = currentUser?.role === 'manager' || currentUser?.role === 'production'
  const refreshNotifications = useCallback(async (signal?: AbortSignal) => {
    if (!hasNotifications) return
    setNotifications(await loadNotifications(1, signal))
  }, [hasNotifications])

  useEffect(() => {
    if (!hasNotifications) return
    const controller = new AbortController()
    void refreshNotifications(controller.signal).catch(() => undefined)
    return () => controller.abort()
  }, [hasNotifications, pathname, refreshNotifications])

  async function openDelivery(notificationId: number, deliveryId: number | null) {
    await markNotificationRead(notificationId)
    setNotificationOpen(false)
    await refreshNotifications()
    if (deliveryId) navigate(`/item-deliveries?delivery=${deliveryId}`)
  }

  return (
    <header className="app-header">
      <div className="app-header__brand">
        <img className="app-header__logo" src={logo} alt="CMU HomeStay" />
        <p className="app-header__app-name">University HomeStay POS</p>
      </div>
      <div className="app-header__actions">
        {hasNotifications ? <button type="button" className={`app-header__notification${notificationOpen ? ' is-active' : ''}`} aria-label={`Notifications${notifications.unread ? `, ${notifications.unread} unread` : ''}`} title="Notifications" onClick={() => { setNotificationOpen(true); void refreshNotifications() }}>
          <AppIcons.notification size={iconSize} strokeWidth={iconStroke} aria-hidden="true" />
          {notifications.unread > 0 ? <span className="app-header__notification-count">{notifications.unread > 99 ? '99+' : notifications.unread}</span> : null}
        </button> : null}
        {currentUser ? <SidebarProfileMenu user={currentUser} logout={logout} updateProfile={updateProfile} /> : null}
      </div>
      <Modal open={notificationOpen} title="Notifications" onClose={() => setNotificationOpen(false)} actions={<Button variant="outline" onClick={() => { setNotificationOpen(false); navigate('/notifications') }}>View All Notifications</Button>}>
        <p className="notification-dialog__summary">{notifications.unread} unread Delivery notification{notifications.unread === 1 ? '' : 's'}.</p>
        <div className="notification-dialog__list">
          {notifications.notifications.slice(0, 5).map((notice) => <article key={notice.id} className={`notification-dialog__item${notice.read_at ? '' : ' is-unread'}`}>
            <div><h3>{notice.title}</h3><div className="notification-dialog__badges"><Badge tone={notice.read_at ? 'neutral' : 'accent'}>{notice.read_at ? 'Read' : 'Unread'}</Badge>{notice.delivery_status ? <Badge tone={notice.delivery_status === 'PENDING_RECEIPT' ? 'warning' : 'success'}>{deliveryStatusLabel(notice.delivery_status)}</Badge> : null}</div><p>{notice.message}</p><small>{formatManilaDateTime(notice.created_at)}</small></div>
            <Button onClick={() => void openDelivery(notice.id, notice.related_entity_id)}>View</Button>
          </article>)}
          {notifications.notifications.length === 0 ? <p className="notification-dialog__empty">No notifications found.</p> : null}
        </div>
      </Modal>
    </header>
  )
}
