import { CashierReportView } from '../features/reports/CashierReportView'
import { useAuth } from '../features/auth/AuthContext'

export function CashierReportPage() {
  const { currentUser } = useAuth()
  const costing = currentUser?.role === 'costing'
  return (
    <section className="page">
      <CashierReportView
        pageDescription={costing || currentUser?.role === 'manager' ? `Station: ${currentUser.station?.name ?? 'Not assigned'}` : 'Review all item-based sales grouped by cashier and Station.'}
        cashierSelection={costing}
        stationScoped={currentUser?.role !== 'admin'}
        fixedStationId={currentUser?.role !== 'admin' ? currentUser?.station?.id : undefined}
      />
    </section>
  )
}
