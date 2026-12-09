export type Item = {
  id: number
  item_code: string
  pos_shortcut: number | null
  can_edit: boolean
  created_by_id: number | null
  name: string
  units_backup: string
  unit: string
  is_active: boolean
  approval_status: 'PENDING' | 'APPROVED'
}

export const ITEM_UNITS = ['PCS', 'PACK', 'BOX', 'BOTTLE', 'CAN', 'CUP', 'SERVING', 'KG', 'G', 'L', 'ML'] as const

export type ItemInput = Pick<Item, 'item_code' | 'name' | 'units_backup' | 'unit'> & Partial<Pick<Item, 'pos_shortcut' | 'is_active'>> & { initial_selling_price?: string; shortcut_station_id?: number }

export type ItemList = {
  items: Item[]
  currentPage: number
  lastPage: number
  total: number
  usedUnits: string[]
}

/** Merge default and saved unit labels into one uppercase list. */
export function mergeUnitSuggestions(...groups: readonly (readonly string[])[]): string[] {
  const seen = new Set<string>()
  const merged: string[] = []

  for (const group of groups) {
    for (const value of group) {
      const unit = value.trim().toUpperCase()
      if (!unit || seen.has(unit)) continue
      seen.add(unit)
      merged.push(unit)
    }
  }

  return merged.sort((left, right) => left.localeCompare(right, undefined, { sensitivity: 'base' }))
}
