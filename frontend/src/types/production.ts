import type { MatchingDateRange } from './pagination'

export type ProductionStatus = 'DRAFT' | 'PENDING_CONFIRMATION' | 'CONFIRMED' | 'CONFIRMED_WITH_VARIANCE'
export type ProductionItem = { id: number; itemId: number; itemCode: string; itemName: string; approvalStatus: 'PENDING' | 'APPROVED' | null; productActive: boolean; currentUnit: string | null; currentSellingPrice?: string | null; priceConflict?: boolean; unit: string; quantityReported: string; quantityConfirmed: string | null; variance: string | null; result: 'SHORT' | 'MATCH' | 'OVER' | null; confirmationNote: string | null }
export type Production = {
  draftRevision: number
  takenOverById: number | null
  id: number
  productionNumber: string
  status: ProductionStatus
  station: { id: number; name: string }
  recordedBy: { id: number; name: string }
  confirmedBy: { id: number; name: string } | null
  productionNote: string | null
  confirmationNote: string | null
  productionDate: string
  recordedAt: string
  submittedAt: string | null
  confirmedAt: string | null
  itemCount: number
  items?: ProductionItem[]
}
export type ProductionList = { productions: Production[]; currentPage: number; lastPage: number; total: number; matchingRange?: MatchingDateRange }
export type ProductionOptions = {
  stations: Array<{ id: number; name: string }>
  items: Array<{ id: number; item_code: string; name: string; units_backup: string; approval_status?: 'PENDING' | 'APPROVED' }>
}
