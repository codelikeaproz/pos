import { createElement, lazy, Suspense, type ComponentProps, type ComponentType } from 'react'
import {
  Book, Bookmark, Briefcase, Building, Calculator, Calendar, Cart, Cube, Eye, Folder, Food, Key,
  Handshake, Headset, Home, Laptop, Lock, Message, Money, Receipt, Saved, Broom,
  type JiggiconComponent
} from 'jiggicons-react'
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

function sidebarIcon(name: string, freeIcon: JiggiconComponent): AppIcon {
  const Fallback = animatedIcon(freeIcon)
  const load = localIcons[`../components/jiggicons/local/${name}.ts`]
  if (!load) return Fallback

  const Icon = animatedIcon(lazy(async () => ({ default: await load() })))
  return function SidebarPreviewIcon(props: AppIconProps) {
    return createElement(Suspense, { fallback: createElement(Fallback, props) }, createElement(Icon, props))
  }
}

export const SidebarIcons = {
  dashboard: sidebarIcon(iconNames.dashboard, Laptop),
  orders: animatedIcon(Cart),
  operations: sidebarIcon(iconNames.operations, Briefcase),
  transactions: sidebarIcon(iconNames.transactions, Handshake),
  reports: sidebarIcon(iconNames.reports, Book),
  management: sidebarIcon(iconNames.management, Key),
  system: sidebarIcon(iconNames.system, Lock),
  items: sidebarIcon(iconNames.items, Cube),
  stationInventory: sidebarIcon(iconNames.stationInventory, Folder),
  price: sidebarIcon(iconNames.price, Bookmark),
  production: sidebarIcon(iconNames.production, Food),
  spoilage: sidebarIcon(iconNames.spoilage, Broom),
  creditMonitoring: sidebarIcon(iconNames.creditMonitoring, Eye),
  officialReceipt: animatedIcon(Receipt),
  miscOrders: sidebarIcon(iconNames.miscOrders, Saved),
  saleRemittance: sidebarIcon(iconNames.saleRemittance, Building),
  salesReport: sidebarIcon(iconNames.salesReport, Money),
  dailyReading: animatedIcon(Calendar),
  cashierReport: sidebarIcon(iconNames.cashierReport, Calculator),
  customerManagement: sidebarIcon(iconNames.customerManagement, Message),
  employee: sidebarIcon(iconNames.employee, Headset),
  station: sidebarIcon(iconNames.station, Home)
} as const satisfies Record<string, AppIcon>
