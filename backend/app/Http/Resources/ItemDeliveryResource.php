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
            'items' => $this->whenLoaded('items', fn () => $this->items->map(function ($line) {
                $sent = self::toCents((string) $line->quantity_sent);
                $received = $line->quantity_received === null ? null : self::toCents((string) $line->quantity_received);
                $variance = $received === null ? null : $received - $sent;

                return [
                    'id' => $line->id,
                    'itemId' => $line->item_id,
                    'itemCode' => $line->item_code,
                    'itemName' => $line->item_name,
                    'unit' => $line->unit,
                    'quantitySent' => $line->quantity_sent,
                    'quantityReceived' => $line->quantity_received,
                    'variance' => $variance === null ? null : self::fromCents($variance),
                    'result' => $variance === null ? null : ($variance < 0 ? 'SHORT' : ($variance > 0 ? 'OVER' : 'MATCH')),
                    'receiverNote' => $line->receiver_note,
                ];
            })),
        ];
    }

    private static function toCents(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }

    private static function fromCents(int $value): string
    {
        $sign = $value < 0 ? '-' : '';
        $absolute = abs($value);

        return $sign.intdiv($absolute, 100).'.'.str_pad((string) ($absolute % 100), 2, '0', STR_PAD_LEFT);
    }
}
