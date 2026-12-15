import { KpiCard, type Kpi } from '../../components/ui/KpiCard'
import { formatPrice } from '../../lib/posCalculations'
import type { SalesReportData } from '../../types/salesReport'

export function SalesReportKpis({ summary }: { summary: SalesReportData['summary'] }) {
  const cards: Kpi[] = [
    { label: 'Total Net Sales', value: formatPrice(summary.netEconomicSales), context: summary.transactions + ' recorded transaction' + (summary.transactions === 1 ? '' : 's') },
    { label: 'Cash / Product Sale', value: formatPrice(summary.cashProductSales), context: 'Before Refunds' },
    { label: 'Customer Receivable', value: formatPrice(summary.customerReceivableSales), context: 'Recorded Credit sales' },
    { label: 'MISC', value: formatPrice(summary.miscSales), context: 'Before Refunds' },
    { label: 'Sales Before Refunds', value: formatPrice(summary.totalSales), context: 'After discounts and voids' },
    { label: 'Senior Discounts', value: formatPrice(summary.seniorDiscounts) },
    { label: 'Void Sales', value: formatPrice(summary.voidSales) },
    { label: 'Refunds', value: formatPrice(summary.economicRefunds), context: summary.refundCount + ' Refund' + (summary.refundCount === 1 ? '' : 's') },
  ]

  return <div className="sales-report__summary">{cards.map((kpi) => <KpiCard key={kpi.label} kpi={kpi} />)}</div>
}
