import { Navigate, Outlet } from 'react-router-dom'
import type { UserRole } from '../../types/auth'
import { useAuth } from './AuthContext'

export function RoleRoute({ allowedRoles }: { allowedRoles: UserRole[] }) {
  const { currentUser } = useAuth()

  if (!currentUser || !allowedRoles.includes(currentUser.role)) {
    return <Navigate to={currentUser?.role === 'admin' || currentUser?.role === 'manager' ? '/dashboard' : currentUser?.role === 'accounting' ? '/accounting-dashboard' : currentUser?.role === 'delivery' ? '/item-deliveries' : '/cashier-home'} replace />
  }

  return <Outlet />
}
