export type DeliveryStatus = 'DRAFT' | 'PENDING_RECEIPT' | 'RECEIVED' | 'RECEIVED_WITH_VARIANCE' | 'CANCELLED'
export type DeliveryItem = { id: number; itemId: number; itemCode: string; itemName: string; unit: string; quantitySent: string; quantityReceived: string | null; variance: string | null; result: 'SHORT' | 'MATCH' | 'OVER' | null; receiverNote: string | null }
export type ItemDelivery = {
  id: number
  deliveryNumber: string
  status: DeliveryStatus
  station: { id: number; name: string }
  deliveredBy: { id: number; name: string }
  receivedBy: { id: number; name: string } | null
  senderNote: string | null
  receiverNote: string | null
  deliveredAt: string
  submittedAt: string | null
  receivedAt: string | null
  itemCount: number
  items?: DeliveryItem[]
}
export type DeliveryList = { deliveries: ItemDelivery[]; currentPage: number; lastPage: number; total: number }
export type DeliveryOptions = {
  stations: Array<{ id: number; name: string }>
  items: Array<{ id: number; item_code: string; name: string; units_backup: string }>
}
