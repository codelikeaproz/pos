export type MatchingDateRange = { from: string | null; to: string | null }

export type DateRangePaginationMeta = {
  current_page: number
  last_page: number
  total: number
  date_range?: MatchingDateRange
}
