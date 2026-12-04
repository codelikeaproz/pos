export type ReadingStation = { id: number; name: string }
export type ReadingTotal = { transaction_count: number; amount: string }
export type ReadingRow = ReadingTotal & { key: string; label: string }
export type DailyReading = {
  business_date: string
  from: string
  to: string
  timezone: string
  station: ReadingStation
  categories: ReadingRow[]
  total: ReadingTotal
}

export type DailyReadingPrintData = { report: DailyReading; printedBy: string }
