import { Navigate, Outlet } from 'react-router-dom'
import { useAuth } from './AuthContext'

export function PosRoute() {
  const { currentUser } = useAuth()
  if (currentUser?.role === 'admin') return <Outlet />
  if ((currentUser?.role === 'cashier' || currentUser?.role === 'manager') && currentUser.station) return <Outlet />
  return <Navigate to="/cashier-home" replace />
}
