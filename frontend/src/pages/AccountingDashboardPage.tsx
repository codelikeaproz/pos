import { useEffect, useState } from 'react'
import { Alert } from '../components/feedback/Alert'
import { LoadingState } from '../components/feedback/LoadingState'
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

  const cards = [
    ['Outstanding Receivables', formatPrice(summary.outstandingReceivables), 'Total remaining balance'],
    ['Collections Today', formatPrice(summary.collectionsToday), `This month: ${formatPrice(summary.collectionsThisMonth)}`],
    ['Customers With Balance', summary.customersWithOutstandingBalance, 'Customers with outstanding debt'],
    ['Unremitted Cash Sales', formatPrice(summary.unremittedCashSales), 'Awaiting remittance']
  ]

  return <section className="page dashboard-page">
    <header className="page__header"><div><h1 className="page__title">Accounting Dashboard</h1><p className="page__description">Receivables, collections, and remittance overview.</p></div></header>
    <div className="dashboard-page__kpis">{cards.map(([label, value, detail]) => <article key={label} className="dashboard-page__kpi"><span className="dashboard-page__kpi-label">{label}</span><strong>{value}</strong><small>{detail}</small></article>)}</div>
  </section>
}
