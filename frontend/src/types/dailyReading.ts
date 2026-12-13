export type ReadingStation = { id: number; name: string }
export type ReadingTotal = { transaction_count: number; amount: string }
export type ReadingRow = ReadingTotal & { key: string; label: string }
export type DailyReading = {
  business_date: string
  from: string
  to: string
  timezone: string
  station: ReadingStation
  categories: (ReadingRow & { pre_discount_amount: string })[]
  subtotal: ReadingTotal
  senior_discounts: ReadingTotal
  refunds?: ReadingTotal
  total: ReadingTotal
}

export type DailyReadingPrintData = { report: DailyReading }

export function dailyReadingRows(report: Pick<DailyReading, 'categories' | 'subtotal' | 'senior_discounts' | 'refunds' | 'total'>): ReadingRow[] {
  const discount = report.senior_discounts
  return [
    ...report.categories.map((row) => ({ ...row, amount: row.pre_discount_amount })),
    { key: 'SUBTOTAL', label: 'Subtotal', ...report.subtotal },
    { key: 'SENIOR_DISCOUNTS', label: 'Senior Discounts', ...discount, amount: discount.amount === '0.00' ? discount.amount : `-${discount.amount}` },
    ...(report.refunds ? [{
      key: 'REFUNDS', label: 'Refunds', ...report.refunds,
      amount: report.refunds.amount === '0.00' ? '0.00' : '-' + report.refunds.amount
    }] : []),
    { key: 'TOTAL', label: 'TOTAL', ...report.total }
  ]
}
