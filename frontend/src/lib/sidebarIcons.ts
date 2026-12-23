import { createElement, lazy, Suspense, type ComponentProps, type ComponentType } from 'react'
import {
  Book, Bookmark, Briefcase, Building, Calculator, Calendar, Cart, Cube, Eye, Folder, Food, Key,
  Handshake, Headset, Home, Laptop, Lock, Message, Money, Receipt, Saved, Broom,
  type JiggiconComponent
} from 'jiggicons-react'
import type { AppIcon, AppIconProps } from './uiIcons'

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
  dashboard: sidebarIcon('dashboard', Laptop),
  orders: animatedIcon(Cart),
  operations: sidebarIcon('toolbox', Briefcase),
  transactions: sidebarIcon('document-arrow-swap', Handshake),
  reports: sidebarIcon('data-bar-grouped', Book),
  management: sidebarIcon('settings', Key),
  system: sidebarIcon('shield-checkmark', Lock),
  items: sidebarIcon('box', Cube),
  stationInventory: sidebarIcon('box-multiple-search', Folder),
  price: sidebarIcon('tag-money', Bookmark),
  production: sidebarIcon('food-add', Food),
  spoilage: sidebarIcon('food-off', Broom),
  creditMonitoring: sidebarIcon('payment', Eye),
  officialReceipt: animatedIcon(Receipt),
  miscOrders: sidebarIcon('cash-box', Saved),
  saleRemittance: sidebarIcon('building-bank', Building),
  salesReport: sidebarIcon('money-bag', Money),
  dailyReading: animatedIcon(Calendar),
  cashierReport: sidebarIcon('cash-register', Calculator),
  customerManagement: sidebarIcon('book-contacts', Message),
  employee: sidebarIcon('people-team', Headset),
  station: sidebarIcon('online-store', Home)
} as const satisfies Record<string, AppIcon>
