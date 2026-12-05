import { AppIcons } from '../lib/icons'
import type { LucideIcon } from 'lucide-react'
import type { UserRole } from '../types/auth'

export type NavItem = {
  path: string
  label: string
  icon: LucideIcon
  title: string
  description: string
  allowedRoles: UserRole[]
  sidebarRoles?: UserRole[]
  group: NavGroupKey
}

export type NavGroupKey = 'main' | 'inventory' | 'sales' | 'reports' | 'customers' | 'administration'

export const navGroupLabels: Record<NavGroupKey, string> = {
  main: 'Main',
  inventory: 'Inventory & Products',
  sales: 'Sales & Transactions',
  reports: 'Reports',
  customers: 'Customers',
  administration: 'Administration'
}

const navGroupOrder: NavGroupKey[] = ['main', 'inventory', 'sales', 'reports', 'customers', 'administration']

export const navItems: NavItem[] = [
  { path: '/dashboard', label: 'Dashboard', icon: AppIcons.dashboard, title: 'Dashboard', description: 'Operational monitoring.', allowedRoles: ['admin', 'manager'], group: 'main' },
  { path: '/accounting-dashboard', label: 'Dashboard', icon: AppIcons.dashboard, title: 'Accounting Dashboard', description: 'Monitor credit and collection activity.', allowedRoles: ['admin', 'accounting'], sidebarRoles: ['accounting'], group: 'main' },
  { path: '/orders', label: 'POS', icon: AppIcons.orders, title: 'POS', description: 'Build sales using inventory from the assigned Station.', allowedRoles: ['admin', 'manager', 'cashier'], group: 'main' },
  { path: '/items', label: 'Product Management', icon: AppIcons.items, title: 'Product Management', description: 'Manage product and food definitions.', allowedRoles: ['admin', 'costing', 'production'], group: 'inventory' },
  { path: '/station-inventory', label: 'Station Inventory', icon: AppIcons.stationInventory, title: 'Station Inventory', description: 'Review Station item quantities.', allowedRoles: ['admin', 'manager'], group: 'inventory' },
  { path: '/prices', label: 'Price', icon: AppIcons.price, title: 'Price', description: 'Manage Station selling-price history.', allowedRoles: ['admin', 'costing'], group: 'inventory' },
  { path: '/productions', label: 'Production', icon: AppIcons.production, title: 'Production', description: 'Record and confirm Station Production.', allowedRoles: ['admin', 'production', 'costing'], group: 'inventory' },
  { path: '/spoilages', label: 'Spoilage', icon: AppIcons.warning, title: 'Spoilage Management', description: 'Record Station spoilage.', allowedRoles: ['admin', 'manager'], group: 'inventory' },
  { path: '/credit-monitoring', label: 'Credit Monitoring', icon: AppIcons.creditMonitoring, title: 'Credit Monitoring', description: 'Monitor outstanding Customer credit.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'sales' },
  { path: '/or-transactions', label: 'O.R Transactions', icon: AppIcons.officialReceipt, title: 'O.R Transactions', description: 'View completed POS Orders.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'sales' },
  { path: '/misc-collections', label: 'MISC Orders', icon: AppIcons.payment, title: 'MISC Orders', description: 'Review item-based MISC O.R transactions.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'sales' },
  { path: '/sale-remittance', label: 'Sale Remittance', icon: AppIcons.payment, title: 'Sale Remittance', description: 'Record completed Cash sales as remitted.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'sales' },
  { path: '/sales-report', label: 'Sales Report', icon: AppIcons.transactions, title: 'Sales Report', description: 'Review historical sales and transaction activity.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'reports' },
  { path: '/daily-reading', label: 'Daily Reading', icon: AppIcons.transactions, title: 'Daily Reading', description: 'Review daily Station transaction totals.', allowedRoles: ['admin', 'costing'], group: 'reports' },
  { path: '/cashier-report', label: 'Cashier Report', icon: AppIcons.cashierReport, title: 'Cashier Report', description: 'Review Product item totals by cashier and Station.', allowedRoles: ['admin', 'accounting', 'manager', 'costing'], group: 'reports' },
  { path: '/stations', label: 'Stations', icon: AppIcons.station, title: 'Stations', description: 'Manage POS locations and Stations.', allowedRoles: ['admin'], group: 'administration' },
  { path: '/customer-management', label: 'Customer Management', icon: AppIcons.customerManagement, title: 'Customer Management', description: 'Manage Customers and credit limits.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'customers' },
  { path: '/employees', label: 'User Management', icon: AppIcons.employee, title: 'User Management', description: 'Manage users and their access roles.', allowedRoles: ['admin', 'manager'], group: 'administration' }
]

// Existing pages stay routable without adding entries to the confirmed sidebar.
const otherPages: NavItem[] = [
  { path: '/notifications', label: 'Notifications', icon: AppIcons.notification, title: 'Notifications', description: 'Review Production workflow notifications.', allowedRoles: ['costing', 'production'], group: 'inventory' },
  { path: '/cashier-home', label: 'Cashier Home', icon: AppIcons.orders, title: 'Cashier Home', description: 'Open POS.', allowedRoles: ['cashier'], group: 'main' },
  { path: '/transactions', label: 'Transactions', icon: AppIcons.transactions, title: 'Transaction History', description: 'View completed sales.', allowedRoles: ['admin', 'cashier'], group: 'sales' }
]

export function getNavGroupsForRole(role: UserRole): { key: NavGroupKey; label: string; items: NavItem[] }[] {
  return navGroupOrder.map((key) => ({
    key,
    label: role === 'production' && key === 'inventory' ? 'Operations' : role === 'manager' && key === 'inventory' ? 'Inventory & Operations' : role === 'manager' && key === 'administration' ? 'Staff' : navGroupLabels[key],
    items: navItems.filter((item) => item.group === key && (item.sidebarRoles ?? item.allowedRoles).includes(role)).map((item) => role === 'manager' && item.path === '/employees' ? { ...item, label: 'Cashier Management', title: 'Cashier Management', description: 'Manage Cashiers assigned to your Station.' } : role === 'production' && item.path === '/items' ? { ...item, label: 'Product Requests', title: 'Product Requests', description: 'Add Products for Production.' } : item)
  })).filter((group) => group.items.length > 0)
}

export function canAccessWorkspaceRoute(path: string, role: UserRole): boolean {
  return [...navItems, ...otherPages].some((item) => item.path === path && item.allowedRoles.includes(role))
}
