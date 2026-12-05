import { Navigate, Outlet } from 'react-router-dom'
import { canAccessWorkspaceRoute } from '../../lib/navigation'
import { homePathForRole } from '../../types/auth'
import { useAuth } from './AuthContext'

export function RoleRoute({ path }: { path: string }) {
  const { currentUser } = useAuth()

  if (!currentUser || !canAccessWorkspaceRoute(path, currentUser.role)) {
    return <Navigate to={currentUser ? homePathForRole(currentUser.role) : '/login'} replace />
  }

  return <Outlet />
}
