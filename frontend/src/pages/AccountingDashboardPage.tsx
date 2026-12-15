import { useEffect, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
import { KpiCard, type Kpi } from '../components/ui/KpiCard'
import { PendingCashRefundNotice } from '../features/refunds/PendingCashRefundNotice'
import { formatPrice } from '../lib/posCalculations'
import { getUserFacingApiMessage } from '../services/apiClient'
import { loadAccountingDashboard, type AccountingSummary } from '../services/accountingDashboardService'
import './dashboard-page.css'

export function AccountingDashboardPage() {
  const [summary, setSummary] = useState<AccountingSummary | null>(null)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    const controller = new AbortController()
    void loadAccountingDashboard(controller.signal).then((data) => setSummary(data.summary)).catch((failure) => { if (!controller.signal.aborted) setError(getUserFacingApiMessage(failure)) })
    return () => controller.abort()
  }, [])

  if (error) return <section className="page"><Alert tone="error">{error}</Alert></section>
  if (!summary) return <section className="page"><LoadingState label="Loading Accounting Dashboard…" /></section>

  const cards: Kpi[] = [
    { label: 'Outstanding Receivables', value: formatPrice(summary.outstandingReceivables), context: 'Total remaining balance' },
    { label: 'Collections Today', value: formatPrice(summary.collectionsToday), context: 'Credit payments received' },
    { label: 'Monthly Collections', value: formatPrice(summary.collectionsThisMonth), context: 'Credit payments received' },
    { label: 'Cash Ready for Remittance', value: formatPrice(summary.unremittedCashSales), context: 'Awaiting turnover to Accounting' },
    { label: 'Customers With Balance', value: summary.customersWithOutstandingBalance, context: 'Customers with outstanding debt' },
    { label: 'Cash Refunds This Month', value: formatPrice(summary.cashRefundsThisMonth), context: 'Confirmed Cash Refunds' }
  ]
  const pendingHistorical = summary.pendingPayoutCount - summary.pendingCashRefundCount

  return <section className="page dashboard-page">
    <header className="page__header"><div><h1 className="page__title">Accounting Dashboard</h1><p className="page__description">Receivables, collections, and remittance overview.</p></div></header>
    <div className="dashboard-page__kpis">{cards.map((card) => <KpiCard key={card.label} kpi={card} />)}</div>
    <PendingCashRefundNotice summary={summary} totalPendingCash={summary.pendingCashRefundAmount} historicalCount={pendingHistorical} />
  </section>
}
