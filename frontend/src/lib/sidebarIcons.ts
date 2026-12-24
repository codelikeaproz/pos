import { createElement, lazy, Suspense, type ComponentProps, type ComponentType } from 'react'
import {
  Book, Bookmark, Briefcase, Building, Calculator, Calendar, Cart, Cube, Eye, Folder, Food, Key,
  Handshake, Headset, Home, Laptop, Message, Money, Receipt, Saved, Broom,
  type JiggiconComponent
} from 'jiggicons-react'
import { ClipboardList, ShieldCheck } from 'lucide-react'
import type { AppIcon, AppIconProps } from './uiIcons'
import iconNames from './sidebarIconNames.json'

function animatedIcon(Icon: ComponentType<ComponentProps<JiggiconComponent>>): AppIcon {
  return function AnimatedSidebarIcon({ size }: AppIconProps) {
    return createElement(Icon, { size, animate: 'hover', sound: false, 'aria-hidden': true })
  }
}

// Licensed source is optional and stays on the developer's machine.
const localIcons = import.meta.env?.DEV
  ? import.meta.glob<JiggiconComponent>(['../components/jiggicons/local/*.ts', '!../components/jiggicons/local/index.ts'], { import: 'default' })
  : {}

function sidebarIcon(name: string, Fallback: AppIcon): AppIcon {
  const load = localIcons[`../components/jiggicons/local/${name}.ts`]
  if (!load) return Fallback

  const Icon = animatedIcon(lazy(async () => ({ default: await load() })))
  return function SidebarPreviewIcon(props: AppIconProps) {
    return createElement(Suspense, { fallback: createElement(Fallback, props) }, createElement(Icon, props))
  }
}

function animatedSidebarIcon(name: string, freeIcon: JiggiconComponent): AppIcon {
  return sidebarIcon(name, animatedIcon(freeIcon))
}

export const SidebarIcons = {
  dashboard: animatedSidebarIcon(iconNames.dashboard, Laptop),
  orders: animatedIcon(Cart),
  operations: animatedSidebarIcon(iconNames.operations, Briefcase),
  transactions: animatedSidebarIcon(iconNames.transactions, Handshake),
  reports: animatedSidebarIcon(iconNames.reports, Book),
  management: animatedSidebarIcon(iconNames.management, Key),
  system: sidebarIcon(iconNames.system, ShieldCheck),
  auditLogs: sidebarIcon(iconNames.auditLogs, ClipboardList),
  items: animatedSidebarIcon(iconNames.items, Cube),
  stationInventory: animatedSidebarIcon(iconNames.stationInventory, Folder),
  price: animatedSidebarIcon(iconNames.price, Bookmark),
  production: animatedSidebarIcon(iconNames.production, Food),
  spoilage: animatedSidebarIcon(iconNames.spoilage, Broom),
  creditMonitoring: animatedSidebarIcon(iconNames.creditMonitoring, Eye),
  officialReceipt: animatedIcon(Receipt),
  miscOrders: animatedSidebarIcon(iconNames.miscOrders, Saved),
  saleRemittance: animatedSidebarIcon(iconNames.saleRemittance, Building),
  salesReport: animatedSidebarIcon(iconNames.salesReport, Money),
  dailyReading: animatedIcon(Calendar),
  cashierReport: animatedSidebarIcon(iconNames.cashierReport, Calculator),
  customerManagement: animatedSidebarIcon(iconNames.customerManagement, Message),
  employee: animatedSidebarIcon(iconNames.employee, Headset),
  station: animatedSidebarIcon(iconNames.station, Home)
} as const satisfies Record<string, AppIcon>
