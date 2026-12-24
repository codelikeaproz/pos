import { Navigate, RouteObject } from 'react-router-dom'
import { ProtectedRoute } from '../features/auth/ProtectedRoute'
import { useAuth } from '../features/auth/AuthContext'
import { RoleRoute } from '../features/auth/RoleRoute'
import { LoginPage } from '../features/auth/LoginPage'
import { AppShell } from '../layouts/AppShell'
import { ApplicationError } from '../components/feedback/ApplicationError'
import { CreditMonitoringPage } from '../pages/CreditMonitoringPage'
import { CustomerManagementPage } from '../pages/CustomerManagementPage'
import { DashboardPage } from '../pages/DashboardPage'
import { DailyReadingPage } from '../pages/DailyReadingPage'
import { AccountingDashboardPage } from '../pages/AccountingDashboardPage'
import { AuditLogsPage } from '../pages/AuditLogsPage'
import { CashierHomePage } from '../pages/CashierHomePage'
import { CashierReportPage } from '../pages/CashierReportPage'
import { EmployeesPage } from '../pages/EmployeesPage'
import { ItemsPage } from '../pages/ItemsPage'
import { MiscCollectionsPage } from '../pages/MiscCollectionsPage'
import { ProductionsPage } from '../pages/ProductionsPage'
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
import { homePathForRole } from '../types/auth'

const workspacePages = {
  'dashboard': <DashboardPage />,
  'employees': <EmployeesPage />,
  'stations': <StationsPage />,
  'station-inventory': <StationInventoryPage />,
  'spoilages': <SpoilagesPage />,
  'sale-remittance': <SaleRemittancesPage />,
  'sales-report': <SalesReportPage />,
  'or-transactions': <OrTransactionsPage />,
  'misc-collections': <MiscCollectionsPage />,
  'credit-monitoring': <CreditMonitoringPage />,
  'customer-management': <CustomerManagementPage />,
  'items': <ItemsPage />,
  'accounting-dashboard': <AccountingDashboardPage />,
  'audit-logs': <AuditLogsPage />,
  'cashier-report': <CashierReportPage />,
  'productions': <ProductionsPage />,
  'notifications': <NotificationsPage />,
  'prices': <PricesPage />,
  'daily-reading': <DailyReadingPage />,
  'cashier-home': <CashierHomePage />,
  'transactions': <TransactionsPage />,
  'orders': <OrdersPage />,
}

export const appRoutes: RouteObject[] = [
  {
    path: '/login',
    element: <LoginPage />,
    errorElement: <ApplicationError />
  },
  {
    path: '/',
    element: <ProtectedRoute />,
    errorElement: <ApplicationError />,
    children: [
      {
        element: <AppShell />,
        children: [
          { index: true, element: <RoleLanding /> },
          ...Object.entries(workspacePages).map(([path, element]) => ({
            path,
            element: <RoleRoute path={`/${path}`} />,
            children: [{ index: true as const, element }]
          })),
          { path: '*', element: <RoleLanding /> }
        ]
      }
    ]
  }
]

function RoleLanding() {
  const { currentUser } = useAuth()
  return <Navigate to={currentUser ? homePathForRole(currentUser.role) : '/login'} replace />
}
