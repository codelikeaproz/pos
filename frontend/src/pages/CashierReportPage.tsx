import { CashierReportView } from '../features/reports/CashierReportView'

export function CashierReportPage() {
  return <section className="page"><header className="page__header"><div><h1 className="page__title">Cashier Report</h1><p className="page__description">Review Product sales grouped by cashier and Station.</p></div></header><CashierReportView /></section>
}
