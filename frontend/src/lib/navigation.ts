import { AppIcons, type AppIcon } from './uiIcons'
import { SidebarIcons } from './sidebarIcons'
import type { UserRole } from '../types/auth'

export type NavItem = {
  path: string
  label: string
  icon: AppIcon
  title: string
  description: string
  allowedRoles: UserRole[]
  sidebarRoles?: UserRole[]
  group?: NavGroupKey
}

type NavGroupKey = 'operations' | 'transactions' | 'reports' | 'management' | 'system'

const sidebarGroups = [
  { key: 'operations', label: 'Operations', icon: SidebarIcons.operations },
  { key: 'transactions', label: 'Transactions', icon: SidebarIcons.transactions },
  { key: 'reports', label: 'Reports', icon: SidebarIcons.reports },
  { key: 'management', label: 'Management', icon: SidebarIcons.management },
  { key: 'system', label: 'System', icon: SidebarIcons.system }
] as const satisfies readonly { key: NavGroupKey; label: string; icon: AppIcon }[]

export type SidebarGroupConfig = (typeof sidebarGroups)[number] & { items: NavItem[] }


export const navItems: NavItem[] = [
  { path: '/dashboard', label: 'Dashboard', icon: SidebarIcons.dashboard, title: 'Dashboard', description: 'Operational monitoring.', allowedRoles: ['admin', 'manager'] },
  { path: '/accounting-dashboard', label: 'Dashboard', icon: SidebarIcons.dashboard, title: 'Accounting Dashboard', description: 'Monitor credit and collection activity.', allowedRoles: ['admin', 'accounting'], sidebarRoles: ['accounting'] },
  { path: '/orders', label: 'POS', icon: SidebarIcons.orders, title: 'POS', description: 'Build sales using inventory from the assigned Station.', allowedRoles: ['admin', 'manager', 'cashier'] },
  { path: '/items', label: 'Product Management', icon: SidebarIcons.items, title: 'Product Management', description: 'Manage product and food definitions.', allowedRoles: ['admin', 'costing', 'production', 'manager'], group: 'operations' },
  { path: '/station-inventory', label: 'Station Inventory', icon: SidebarIcons.stationInventory, title: 'Station Inventory', description: 'Review Station item quantities.', allowedRoles: ['admin', 'manager'], group: 'operations' },
  { path: '/prices', label: 'Price', icon: SidebarIcons.price, title: 'Price', description: 'Manage Station selling-price history.', allowedRoles: ['admin', 'costing', 'manager'], group: 'operations' },
  { path: '/productions', label: 'Production', icon: SidebarIcons.production, title: 'Production', description: 'Record and confirm Station Production.', allowedRoles: ['admin', 'production', 'costing', 'manager'], group: 'operations' },
  { path: '/spoilages', label: 'Spoilage', icon: SidebarIcons.spoilage, title: 'Spoilage Management', description: 'Record Station spoilage.', allowedRoles: ['admin', 'manager'], group: 'operations' },
  { path: '/credit-monitoring', label: 'Credit Monitoring', icon: SidebarIcons.creditMonitoring, title: 'Credit Monitoring', description: 'Monitor outstanding Customer credit.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'transactions' },
  { path: '/or-transactions', label: 'O.R. Transactions', icon: SidebarIcons.officialReceipt, title: 'O.R Transactions', description: 'View completed POS Orders.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'transactions' },
  { path: '/misc-collections', label: 'MISC Orders', icon: SidebarIcons.miscOrders, title: 'MISC Orders', description: 'Review item-based MISC O.R transactions.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'transactions' },
  { path: '/sale-remittance', label: 'Sale Remittance', icon: SidebarIcons.saleRemittance, title: 'Sale Remittance', description: 'Record completed Cash sales as remitted.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'transactions' },
  { path: '/sales-report', label: 'Sales', icon: SidebarIcons.salesReport, title: 'Sales Report', description: 'Review historical sales and transaction activity.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'reports' },
  { path: '/daily-reading', label: 'Reading', icon: SidebarIcons.dailyReading, title: 'Daily Reading', description: 'Review daily Station transaction totals.', allowedRoles: ['admin', 'accounting', 'costing', 'manager'], group: 'reports' },
  { path: '/cashier-report', label: 'Cashier', icon: SidebarIcons.cashierReport, title: 'Cashier Report', description: 'Review Product item totals by cashier and Station.', allowedRoles: ['admin', 'accounting', 'manager', 'costing'], group: 'reports' },
  { path: '/customer-management', label: 'Customer Management', icon: SidebarIcons.customerManagement, title: 'Customer Management', description: 'Manage Customers and credit limits.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'management' },
  { path: '/employees', label: 'User Management', icon: SidebarIcons.employee, title: 'User Management', description: 'Manage users and their access roles.', allowedRoles: ['admin', 'manager'], group: 'management' },
  { path: '/stations', label: 'Station Management', icon: SidebarIcons.station, title: 'Stations', description: 'Manage POS locations and Stations.', allowedRoles: ['admin'], group: 'management' },
  { path: '/audit-logs', label: 'Logs', icon: SidebarIcons.auditLogs, title: 'Logs', description: 'Review recorded system activity.', allowedRoles: ['admin', 'manager'], group: 'system' }
]

// Existing pages stay routable without adding entries to the confirmed sidebar.
const otherPages: NavItem[] = [
  { path: '/notifications', label: 'Notifications', icon: AppIcons.notification, title: 'Notifications', description: 'Review Production workflow notifications.', allowedRoles: ['costing', 'production', 'manager'], group: 'operations' },
  { path: '/cashier-home', label: 'Cashier Home', icon: SidebarIcons.orders, title: 'Cashier Home', description: 'Open POS.', allowedRoles: ['cashier'] },
  { path: '/transactions', label: 'Transactions', icon: AppIcons.transactions, title: 'Transaction History', description: 'View completed sales.', allowedRoles: ['admin', 'cashier'], group: 'transactions' }
]

export function getSidebarNavigation(role: UserRole) {
  const items = navItems.filter((item) => (item.sidebarRoles ?? item.allowedRoles).includes(role))
    .map((item) => role === 'production' && item.path === '/items' ? { ...item, label: 'Product Requests' } : item)

  return {
    standalone: items.filter((item) => !item.group),
    groups: sidebarGroups.map((group) => ({ ...group, items: items.filter((item) => item.group === group.key) }))
      .filter((group) => group.items.length > 0)
  }
}


export function canAccessWorkspaceRoute(path: string, role: UserRole): boolean {
  return [...navItems, ...otherPages].some((item) => item.path === path && item.allowedRoles.includes(role))
}
