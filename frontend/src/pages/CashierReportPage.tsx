import { CashierReportView } from '../features/reports/CashierReportView'
import { useAuth } from '../features/auth/AuthContext'

export function CashierReportPage() {
  const { currentUser } = useAuth()
  return <section className="page"><header className="page__header"><div><h1 className="page__title">Cashier Report</h1><p className="page__description">Review Product sales grouped by cashier and Station.</p></div></header><CashierReportView fixedStationId={currentUser?.role === 'manager' ? currentUser.station?.id : undefined} /></section>
}
