export type Item = {
  id: number
  item_code: string
  pos_shortcut: number | null
  name: string
  units_backup: string
  unit: string
  is_active: boolean
  approval_status: 'PENDING' | 'APPROVED'
  created_by_id: number | null
  requested_by_station_id: number | null
  approved_by_id: number | null
  approved_at: string | null
}

export const ITEM_UNITS = ['pcs', 'pack', 'box', 'bottle', 'can', 'cup', 'serving', 'kg', 'g', 'L', 'mL'] as const

export type ItemInput = Pick<Item, 'item_code' | 'name' | 'units_backup' | 'unit'> & Partial<Pick<Item, 'pos_shortcut' | 'is_active'>> & { initial_selling_price?: string; shortcut_station_id?: number }

export type ItemList = {
  items: Item[]
  currentPage: number
  lastPage: number
  total: number
  usedUnits: string[]
}

/** Merge default and saved unit labels with case-insensitive dedupe (first-seen casing wins). */
export function mergeUnitSuggestions(...groups: readonly (readonly string[])[]): string[] {
  const seen = new Set<string>()
  const merged: string[] = []

  for (const group of groups) {
    for (const value of group) {
      const trimmed = value.trim()
      if (!trimmed) continue
      const key = trimmed.toLowerCase()
      if (seen.has(key)) continue
      seen.add(key)
      merged.push(trimmed)
    }
  }

  return merged.sort((left, right) => left.localeCompare(right, undefined, { sensitivity: 'base' }))
}
