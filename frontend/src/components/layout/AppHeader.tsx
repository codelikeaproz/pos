import { useCallback, useEffect, useRef, useState } from 'react'
import { useLocation, useNavigate } from 'react-router-dom'
import logo from '../../assets/cmuhomestaylogo.webp'
import { Modal } from '../feedback/Modal'
import { LoadingState } from '../feedback/LoadingState'
import { Button } from '../ui/Button'
import { Badge } from '../ui/Badge'
import { useAuth } from '../../features/auth/AuthContext'
import { AppIcons, iconSize, iconStroke } from '../../lib/uiIcons'
import { formatManilaDateTime } from '../../lib/dateTime'
import { loadNotifications, markAllNotificationsRead, markNotificationRead } from '../../services/notificationService'
import { getAuthToken } from '../../services/authToken'
import type { NotificationList } from '../../types/notification'
import { SidebarProfileMenu } from './SidebarProfileMenu'
import './app-header.css'

const productionStatusLabel = (status: string | null) => status ? ({ DRAFT: 'Draft', PENDING_CONFIRMATION: 'Pending Confirmation', CONFIRMED: 'Confirmed', CONFIRMED_WITH_VARIANCE: 'Confirmed with Variance' }[status] ?? status) : null

export function AppHeader() {
  const { currentUser, logout, updateProfile } = useAuth()
  const pathname = useLocation().pathname
  const navigate = useNavigate()
  const [notifications, setNotifications] = useState<NotificationList | null>(null)
  const [notificationOpen, setNotificationOpen] = useState(false)
  const [notificationError, setNotificationError] = useState(false)
  const activeRequest = useRef<AbortController | null>(null)
  const mounted = useRef(false)
  const hasNotifications = Boolean(currentUser?.station && (currentUser.role === 'costing' || currentUser.role === 'production' || currentUser.role === 'manager'))
  const refreshNotifications = useCallback(async () => {
    const token = getAuthToken()
    if (!hasNotifications || !token) return
    activeRequest.current?.abort()
    const controller = new AbortController()
    activeRequest.current = controller
    try {
      const result = await loadNotifications(1, controller.signal)
      if (!controller.signal.aborted && getAuthToken() === token) {
        setNotifications(result)
        setNotificationError(false)
      }
    } catch {
      if (!controller.signal.aborted && getAuthToken() === token) {
        setNotifications(null)
        setNotificationError(true)
      }
    }
  }, [hasNotifications])

  useEffect(() => {
    if (!hasNotifications) return
    mounted.current = true
    const refresh = () => void refreshNotifications()
    refresh()
    const timer = window.setInterval(refresh, 30_000)
    window.addEventListener('notifications-read', refresh)
    return () => {
      mounted.current = false
      window.clearInterval(timer)
      window.removeEventListener('notifications-read', refresh)
      activeRequest.current?.abort()
    }
  }, [hasNotifications, pathname, refreshNotifications])

  async function updateReadState(notificationId?: number, productionId?: number | null) {
    const token = getAuthToken()
    try {
      if (notificationId === undefined) await markAllNotificationsRead()
      else await markNotificationRead(notificationId)
      if (productionId && mounted.current && getAuthToken() === token) {
        setNotificationOpen(false)
        navigate(`/productions?production=${productionId}`)
      }
    } catch {
      if (mounted.current && getAuthToken() === token) setNotificationError(true)
    }
  }

  return (
    <header className="app-header">
      <div className="app-header__brand">
        <img className="app-header__logo" src={logo} alt="CMU HomeStay" />
        <p className="app-header__app-name">University Point of Sale System</p>
      </div>
      <div className="app-header__actions">
        {hasNotifications ? <button type="button" className={`app-header__notification${notificationOpen ? ' is-active' : ''}`} aria-label={`Notifications${notifications?.unread ? `, ${notifications.unread} unread` : ''}`} title="Notifications" onClick={() => { setNotificationOpen(true); setNotificationError(false); void refreshNotifications() }}>
          <AppIcons.notification size={iconSize} strokeWidth={iconStroke} aria-hidden="true" />
          {notifications?.unread ? <span className="app-header__notification-count">{notifications.unread > 99 ? '99+' : notifications.unread}</span> : null}
        </button> : null}
        {currentUser ? <SidebarProfileMenu user={currentUser} logout={logout} updateProfile={updateProfile} /> : null}
      </div>
      <Modal open={hasNotifications && notificationOpen} title="Notifications" onClose={() => setNotificationOpen(false)} actions={<><Button variant="outline" disabled={!notifications?.unread} onClick={() => void updateReadState()}>Mark All as Read</Button><Button variant="outline" onClick={() => { setNotificationOpen(false); navigate('/notifications') }}>View All Notifications</Button></>}>
        {notificationError ? <p role="alert">Unable to update notifications. Please try again.</p> : null}
        {notifications ? <>
        <p className="notification-dialog__summary">{notifications.unread} unread Production notification{notifications.unread === 1 ? '' : 's'}.</p>
        <div className="notification-dialog__list">
          {notifications.notifications.slice(0, 5).map((notice) => <article key={notice.id} className={`notification-dialog__item${notice.read_at ? '' : ' is-unread'}`}>
            <div><h3>{notice.title}</h3><div className="notification-dialog__badges"><Badge tone={notice.read_at ? 'neutral' : 'accent'}>{notice.read_at ? 'Read' : 'Unread'}</Badge>{notice.production_status ? <Badge tone={notice.production_status === 'PENDING_CONFIRMATION' ? 'warning' : 'success'}>{productionStatusLabel(notice.production_status)}</Badge> : null}</div><p>{notice.message}</p><small>{formatManilaDateTime(notice.created_at)}</small></div>
            {notice.production_status || !notice.read_at ? <Button onClick={() => void updateReadState(notice.id, notice.production_status ? notice.related_entity_id : null)}>{notice.production_status ? 'View' : 'Mark as Read'}</Button> : null}
          </article>)}
          {notifications.notifications.length === 0 ? <p className="notification-dialog__empty">No notifications found.</p> : null}
        </div>
        </> : !notificationError ? <LoadingState label="Loading notifications…" /> : null}
      </Modal>
    </header>
  )
}
