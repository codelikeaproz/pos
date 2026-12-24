import { formatManilaDateRange } from '../../lib/dateTime'
import type { MatchingDateRange } from '../../types/pagination'
import './list-period-summary.css'

type Props = {
  total?: number
  label?: string
  from: string
  to: string
  matchingRange?: MatchingDateRange
  uppercase?: boolean
}

export function ListPeriodSummary({ total, label, from, to, matchingRange, uppercase }: Props) {
  const period = !from && !to && total !== undefined && matchingRange?.from && matchingRange.to
    ? formatManilaDateRange(matchingRange.from, matchingRange.to, uppercase) + ' · All Dates'
    : formatManilaDateRange(from, to, uppercase)

  return <div className="list-period-summary">
    {total !== undefined && label ? <span>{total} {label}{total === 1 ? '' : 's'}</span> : null}
    <span className="list-period-summary__range">{period}</span>
  </div>
}
