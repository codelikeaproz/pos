import { Outlet, useLocation } from 'react-router-dom'
import { AppHeader } from '../components/layout/AppHeader'
import { AppSidebar } from '../components/layout/AppSidebar'
import { useAuth } from '../features/auth/AuthContext'
import './app-shell.css'

export function AppShell() {
  const pathname = useLocation().pathname
  const isPos = pathname === '/orders'
  const isCashierHome = pathname === '/cashier-home'
  const { currentUser } = useAuth()
  return (
    <div key={`${currentUser?.id}:${currentUser?.role}:${currentUser?.station?.id}`} className={`app-shell${isPos ? ' app-shell--pos' : ''}`}>
      {!isPos ? <AppHeader /> : null}
      <div className="app-shell__body">
        {!isPos && currentUser?.role !== 'cashier' ? <AppSidebar /> : null}
        <div className="app-shell__workspace">
          <main className={`app-shell__content${isCashierHome ? ' app-shell__content--centered' : ''}`}>
            {currentUser?.role === 'accounting' ? <p className="page__description">Station: {currentUser.station?.name ?? 'Not assigned'}</p> : null}
            <Outlet />
          </main>
        </div>
      </div>
      {!isPos ? <footer className="app-shell__footer">Copyright © 2026 Software Development Department. All Rights Reserved.</footer> : null}
    </div>
  )
}
