import { Modal } from '../../components/feedback/Modal'
import { CashierReportView } from './CashierReportView'

export function CashierReportDialog({ open, stationId, onClose }: { open: boolean; stationId: number; onClose: () => void }) {
  return <Modal open={open} title="Cashier Report" size="large" onClose={onClose}><CashierReportView fixedStationId={stationId} /></Modal>
}
