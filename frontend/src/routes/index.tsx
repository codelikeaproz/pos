import { Navigate, RouteObject } from 'react-router-dom'
import { ProtectedRoute } from '../features/auth/ProtectedRoute'
import { useAuth } from '../features/auth/AuthContext'
import { RoleRoute } from '../features/auth/RoleRoute'
import { PosRoute } from '../features/auth/PosRoute'
import { LoginPage } from '../features/auth/LoginPage'
import { AppShell } from '../layouts/AppShell'
import { CreditMonitoringPage } from '../pages/CreditMonitoringPage'
import { CustomerManagementPage } from '../pages/CustomerManagementPage'
import { DashboardPage } from '../pages/DashboardPage'
import { AccountingDashboardPage } from '../pages/AccountingDashboardPage'
import { CashierHomePage } from '../pages/CashierHomePage'
import { CashierReportPage } from '../pages/CashierReportPage'
import { EmployeesPage } from '../pages/EmployeesPage'
import { ItemsPage } from '../pages/ItemsPage'
import { MonthlyEndInventoryPage } from '../pages/MonthlyEndInventoryPage'
import { MiscCollectionsPage } from '../pages/MiscCollectionsPage'
import { ItemDeliveriesPage } from '../pages/ItemDeliveriesPage'
import { OrdersPage } from '../pages/OrdersPage'
import { OrTransactionsPage } from '../pages/OrTransactionsPage'
import { PricesPage } from '../pages/PricesPage'
import { SaleRemittancesPage } from '../pages/SaleRemittancesPage'
import { SalesReportPage } from '../pages/SalesReportPage'
import { NotificationsPage } from '../pages/NotificationsPage'
import { StationsPage } from '../pages/StationsPage'
import { StationInventoryPage } from '../pages/StationInventoryPage'
import { SpoilagesPage } from '../pages/SpoilagesPage'
import { TransactionsPage } from '../pages/TransactionsPage'

export const appRoutes: RouteObject[] = [
  {
    path: '/login',
    element: <LoginPage />
  },
  {
    path: '/',
    element: <ProtectedRoute />,
    children: [
      {
        element: <AppShell />,
        children: [
          { index: true, element: <RoleLanding /> },
          {
            element: <RoleRoute allowedRoles={['admin', 'manager']} />,
            children: [
              { path: 'dashboard', element: <DashboardPage /> },
              { path: 'employees', element: <EmployeesPage /> },
              { path: 'items', element: <RoleRoute allowedRoles={['admin']} /> , children: [{ index: true, element: <ItemsPage /> }] },
              { path: 'monthly-end-inventory', element: <MonthlyEndInventoryPage /> },
              { path: 'prices', element: <RoleRoute allowedRoles={['admin']} />, children: [{ index: true, element: <PricesPage /> }] },
              { path: 'stations', element: <RoleRoute allowedRoles={['admin']} />, children: [{ index: true, element: <StationsPage /> }] },
              { path: 'station-inventory', element: <StationInventoryPage /> },
              { path: 'item-deliveries', element: <ItemDeliveriesPage /> },
              { path: 'spoilages', element: <SpoilagesPage /> }
            ]
          },
          { element: <RoleRoute allowedRoles={['admin', 'accounting', 'manager']} />, children: [
            { path: 'accounting-dashboard', element: <AccountingDashboardPage /> },
            { path: 'sale-remittance', element: <SaleRemittancesPage /> },
            { path: 'sales-report', element: <SalesReportPage /> },
            { path: 'cashier-report', element: <CashierReportPage /> },
            { path: 'or-transactions', element: <OrTransactionsPage /> },
            { path: 'misc-collections', element: <MiscCollectionsPage /> },
            { path: 'credit-monitoring', element: <CreditMonitoringPage /> },
            { path: 'customer-management', element: <CustomerManagementPage /> }
          ] },
          { element: <RoleRoute allowedRoles={['delivery']} />, children: [{ path: 'item-deliveries', element: <ItemDeliveriesPage /> }] },
          { element: <RoleRoute allowedRoles={['manager', 'delivery']} />, children: [{ path: 'notifications', element: <NotificationsPage /> }] },
          { element: <RoleRoute allowedRoles={['cashier']} />, children: [{ path: 'cashier-home', element: <CashierHomePage /> }] },
          { element: <RoleRoute allowedRoles={['admin', 'cashier']} />, children: [{ path: 'transactions', element: <TransactionsPage /> }] },
          { element: <PosRoute />, children: [{ path: 'orders', element: <OrdersPage /> }] },
          { path: '*', element: <RoleLanding /> }
        ]
      }
    ]
  }
]

function RoleLanding() {
  const { currentUser } = useAuth()
  return <Navigate to={currentUser?.role === 'admin' || currentUser?.role === 'manager' ? '/dashboard' : currentUser?.role === 'accounting' ? '/accounting-dashboard' : currentUser?.role === 'delivery' ? '/item-deliveries' : '/cashier-home'} replace />
}
