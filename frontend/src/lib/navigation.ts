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
  { path: '/accounting-dashboard', label: 'Dashboard', icon: AppIcons.dashboard, title: 'Accounting Dashboard', description: 'Monitor credit and collection activity.', allowedRoles: ['accounting'], group: 'main' },
  { path: '/orders', label: 'POS', icon: AppIcons.orders, title: 'POS', description: 'Build sales using inventory from the assigned Station.', allowedRoles: ['admin', 'manager', 'cashier'], group: 'main' },
  { path: '/items', label: 'Product Management', icon: AppIcons.items, title: 'Product Management', description: 'Manage product and food definitions.', allowedRoles: ['admin'], group: 'inventory' },
  { path: '/station-inventory', label: 'Station Inventory', icon: AppIcons.stationInventory, title: 'Station Inventory', description: 'Review Station item quantities.', allowedRoles: ['admin', 'manager'], group: 'inventory' },
  { path: '/prices', label: 'Price', icon: AppIcons.price, title: 'Price', description: 'Manage Station selling-price history.', allowedRoles: ['admin', 'costing'], group: 'inventory' },
  { path: '/item-deliveries', label: 'Item Delivery', icon: AppIcons.itemDelivery, title: 'Item Delivery', description: 'Send, receive, and review Deliveries.', allowedRoles: ['admin', 'manager', 'production'], group: 'inventory' },
  { path: '/spoilages', label: 'Spoilage', icon: AppIcons.warning, title: 'Spoilage Management', description: 'Record Station spoilage.', allowedRoles: ['admin', 'manager'], group: 'inventory' },
  { path: '/credit-monitoring', label: 'Credit Monitoring', icon: AppIcons.creditMonitoring, title: 'Credit Monitoring', description: 'Monitor outstanding Customer credit.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'sales' },
  { path: '/or-transactions', label: 'O.R Transactions', icon: AppIcons.officialReceipt, title: 'O.R Transactions', description: 'View completed POS Orders.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'sales' },
  { path: '/misc-collections', label: 'MISC Orders', icon: AppIcons.payment, title: 'MISC Orders', description: 'Review item-based MISC O.R transactions.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'sales' },
  { path: '/sale-remittance', label: 'Sale Remittance', icon: AppIcons.payment, title: 'Sale Remittance', description: 'Record completed Cash sales as remitted.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'sales' },
  { path: '/sales-report', label: 'Sales Report', icon: AppIcons.transactions, title: 'Sales Report', description: 'Review historical sales and transaction activity.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'reports' },
  { path: '/cashier-report', label: 'Cashier Report', icon: AppIcons.cashierReport, title: 'Cashier Report', description: 'Review Product item totals by cashier and Station.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'reports' },
  { path: '/stations', label: 'Stations', icon: AppIcons.station, title: 'Stations', description: 'Manage POS locations and Stations.', allowedRoles: ['admin'], group: 'administration' },
  { path: '/customer-management', label: 'Customer Management', icon: AppIcons.customerManagement, title: 'Customer Management', description: 'Manage Customers and credit limits.', allowedRoles: ['admin', 'accounting', 'manager'], group: 'customers' },
  { path: '/employees', label: 'User Management', icon: AppIcons.employee, title: 'User Management', description: 'Manage users and their access roles.', allowedRoles: ['admin', 'manager'], group: 'administration' }
]

// Existing pages stay routable without adding entries to the confirmed sidebar.
const otherPages: NavItem[] = [
  { path: '/notifications', label: 'Notifications', icon: AppIcons.notification, title: 'Notifications', description: 'Review Delivery workflow notifications.', allowedRoles: ['manager', 'production'], group: 'inventory' },
  { path: '/role-home', label: 'Workspace', icon: AppIcons.dashboard, title: 'Costing', description: 'Costing workspace foundation.', allowedRoles: ['costing'], group: 'main' },
  { path: '/cashier-home', label: 'Cashier Home', icon: AppIcons.orders, title: 'Cashier Home', description: 'Open POS.', allowedRoles: ['cashier'], group: 'main' },
  { path: '/transactions', label: 'Transactions', icon: AppIcons.transactions, title: 'Transaction History', description: 'View completed sales.', allowedRoles: ['admin', 'cashier'], group: 'sales' }
]

export function getNavGroupsForRole(role: UserRole): { key: NavGroupKey; label: string; items: NavItem[] }[] {
  return navGroupOrder.map((key) => ({
    key,
    label: role === 'production' && key === 'inventory' ? 'Operations' : role === 'manager' && key === 'inventory' ? 'Inventory & Operations' : role === 'manager' && key === 'administration' ? 'Staff' : navGroupLabels[key],
    items: navItems.filter((item) => item.group === key && item.allowedRoles.includes(role)).map((item) => role === 'manager' && item.path === '/employees' ? { ...item, label: 'Cashier Management', title: 'Cashier Management', description: 'Manage Cashiers assigned to your Station.' } : role === 'production' && item.path === '/item-deliveries' ? { ...item, label: 'Production', title: 'Production', description: 'Use the existing Delivery workflow during the Production transition.' } : item)
  })).filter((group) => group.items.length > 0)
}

export function getNavItemByPath(pathname: string): NavItem {
  return [...navItems, ...otherPages].find((item) => item.path === pathname) ?? navItems[0]
}
