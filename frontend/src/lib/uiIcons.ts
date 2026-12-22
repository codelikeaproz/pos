import type { AriaAttributes, ComponentType } from 'react'
import {
  ArrowDown,
  ArrowUp,
  Bell,
  CircleCheck,
  CircleOff,
  CircleX,
  ChevronDown,
  ClipboardList,
  FilePlus,
  Eye,
  EyeOff,
  FileSpreadsheet,
  Info,
  LogOut,
  Pencil,
  Plus,
  Printer,
  RefreshCw,
  Save,
  Search,
  Trash2,
  TriangleAlert,
  UserRound,
  X
} from 'lucide-react'

export const iconStroke = 2
export const iconSize = 20
export const iconSizeNav = 20
export const iconSizeStatus = 24

export type AppIconProps = Pick<AriaAttributes, 'aria-hidden'> & { size?: number; strokeWidth?: number }
export type AppIcon = ComponentType<AppIconProps>

export const AppIcons = {
  transactions: ClipboardList,
  search: Search,
  add: Plus,
  edit: Pencil,
  delete: Trash2,
  save: Save,
  logout: LogOut,
  success: CircleCheck,
  activate: CircleCheck,
  deactivate: CircleOff,
  view: Eye,
  visibilityOff: EyeOff,
  warning: TriangleAlert,
  error: CircleX,
  info: Info,
  close: X,
  sortAscending: ArrowUp,
  sortDescending: ArrowDown,
  print: Printer,
  notification: Bell,
  refresh: RefreshCw,
  newOrder: FilePlus,
  exportExcel: FileSpreadsheet,
  chevronDown: ChevronDown,
  profile: UserRound
} as const satisfies Record<string, AppIcon>
