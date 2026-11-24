<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemDeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'deliveryNumber' => $this->delivery_number,
            'status' => $this->status,
            'station' => ['id' => $this->station->id, 'name' => $this->station->name],
            'deliveredBy' => ['id' => $this->deliveredBy->id, 'name' => $this->deliveredBy->name],
            'receivedBy' => $this->received_by_id ? ['id' => $this->receivedBy->id, 'name' => $this->receivedBy->name] : null,
            'senderNote' => $this->sender_note,
            'receiverNote' => $this->receiver_note,
            'deliveredAt' => $this->delivered_at->toIso8601String(),
            'submittedAt' => $this->submitted_at?->toIso8601String(),
            'receivedAt' => $this->received_at?->toIso8601String(),
            'itemCount' => $this->whenCounted('items'),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($line) => [
                'id' => $line->id,
                'itemId' => $line->item_id,
                'itemCode' => $line->item_code,
                'itemName' => $line->item_name,
                'unit' => $line->unit,
                'quantitySent' => $line->quantity_sent,
                'quantityReceived' => $line->quantity_received,
                'variance' => $line->quantity_received === null ? null : number_format((float) $line->quantity_received - (float) $line->quantity_sent, 2, '.', ''),
                'result' => $line->quantity_received === null ? null : ((float) $line->quantity_received < (float) $line->quantity_sent ? 'SHORT' : ((float) $line->quantity_received > (float) $line->quantity_sent ? 'OVER' : 'MATCH')),
                'receiverNote' => $line->receiver_note,
            ])),
        ];
    }
}
