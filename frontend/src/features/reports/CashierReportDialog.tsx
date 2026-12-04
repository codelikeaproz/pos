import { Modal } from '../../components/feedback/Modal'
import { useAuth } from '../auth/AuthContext'
import { CashierReportView } from './CashierReportView'

export function CashierReportDialog({ open, stationId, onClose }: { open: boolean; stationId: number; onClose: () => void }) {
  const { currentUser } = useAuth()

  return (
    <Modal open={open} title="Cashier Report" size="large" onClose={onClose}>
      <CashierReportView fixedStationId={stationId} showPrintAction={currentUser?.role !== 'cashier'} />
    </Modal>
  )
}
