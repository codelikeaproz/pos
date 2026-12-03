export type PriceRecord = {
  id: number
  station: { id: number; name: string }
  item: { id: number; itemCode: string; name: string }
  amount: string
  isActive: boolean
  createdAt: string | null
}

export type PriceList = {
  prices: PriceRecord[]
  currentPage: number
  lastPage: number
  total: number
}

export type PriceItemOption = { id: number; item_code: string; name: string; current_price: string | null; price_conflict: boolean }
export type PriceStationOption = { id: number; name: string }
export type PriceOptions = { items: PriceItemOption[]; stations: PriceStationOption[]; station: PriceStationOption | null }
