<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'productionNumber' => $this->delivery_number,
            'status' => $this->status,
            'station' => ['id' => $this->station->id, 'name' => $this->station->name],
            'recordedBy' => ['id' => $this->recordedBy->id, 'name' => $this->recordedBy->name],
            'confirmedBy' => $this->received_by_id ? ['id' => $this->confirmedBy->id, 'name' => $this->confirmedBy->name] : null,
            'productionNote' => $this->sender_note,
            'confirmationNote' => $this->receiver_note,
            'recordedAt' => $this->delivered_at->toIso8601String(),
            'productionDate' => $this->production_date ?? $this->delivered_at->copy()->setTimezone('Asia/Manila')->toDateString(),
            'draftRevision' => $this->draft_revision ?? 0,
            'takenOverById' => $this->taken_over_by_id,
            'takenOverAt' => $this->taken_over_at?->toIso8601String(),
            'submittedById' => $this->submitted_by_id,
            'submittedAt' => $this->submitted_at?->toIso8601String(),
            'confirmedAt' => $this->received_at?->toIso8601String(),
            'itemCount' => $this->whenCounted('items'),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(function ($line) {
                $reported = self::toCents((string) $line->quantity_sent);
                $confirmed = $line->quantity_received === null ? null : self::toCents((string) $line->quantity_received);
                $variance = $confirmed === null ? null : $confirmed - $reported;
                $prices = $this->relationLoaded('reviewPrices') ? $this->reviewPrices->get($line->item_id, collect()) : collect();

                return [
                    'id' => $line->id,
                    'itemId' => $line->item_id,
                    'itemCode' => $line->item_code,
                    'itemName' => $line->item_name,
                    'approvalStatus' => $line->item?->approval_status,
                    'productActive' => $line->item?->is_active ?? false,
                    'currentUnit' => $line->item?->units_backup,
                    'currentSellingPrice' => $this->when($this->relationLoaded('reviewPrices'), fn () => $prices->count() === 1 && $prices->first()->amount > 0 ? $prices->first()->amount : null),
                    'priceConflict' => $this->when($this->relationLoaded('reviewPrices'), fn () => $prices->count() > 1),
                    'unit' => $line->unit,
                    'quantityReported' => $line->quantity_sent,
                    'quantityConfirmed' => $line->quantity_received,
                    'variance' => $variance === null ? null : self::fromCents($variance),
                    'result' => $variance === null ? null : ($variance < 0 ? 'SHORT' : ($variance > 0 ? 'OVER' : 'MATCH')),
                    'confirmationNote' => $line->receiver_note,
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
