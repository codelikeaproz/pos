import { Outlet, matchPath, useLocation } from 'react-router-dom'
import { Alert } from '../components/feedback/Alert'
import { AppHeader } from '../components/layout/AppHeader'
import { AppSidebar } from '../components/layout/AppSidebar'
import { useAuth } from '../features/auth/AuthContext'
import './app-shell.css'

export function AppShell() {
  const pathname = useLocation().pathname
  const { currentUser } = useAuth()
  const missingStation = Boolean(currentUser && currentUser.role !== 'admin' && !currentUser.station)
  const isPos = !missingStation && Boolean(matchPath('/orders', pathname))
  const isCashierHome = Boolean(matchPath('/cashier-home', pathname))
  return (
    <div key={`${currentUser?.id}:${currentUser?.role}:${currentUser?.station?.id}`} className={`app-shell${isPos ? ' app-shell--pos' : ''}`}>
      {!isPos ? <AppHeader /> : null}
      <div className="app-shell__body">
        {!missingStation && currentUser?.role !== 'cashier' ? <AppSidebar hidden={isPos} /> : null}
        <div className="app-shell__workspace">
          <main className={`app-shell__content${isCashierHome ? ' app-shell__content--centered' : ''}`}>
            {missingStation ? (
              <Alert tone="warning" title="Station assignment required">
                Your account has no assigned Station. Ask a system administrator to assign one, then sign in again.
              </Alert>
            ) : <>
              {currentUser?.role === 'accounting' ? <p className="page__description">Station: {currentUser.station?.name}</p> : null}
              <Outlet />
            </>}
          </main>
        </div>
      </div>
      {!isPos ? <footer className="app-shell__footer">Copyright © 2026 Software Development Department. All Rights Reserved.</footer> : null}
    </div>
  )
}
