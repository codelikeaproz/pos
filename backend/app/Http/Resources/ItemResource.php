<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\Item;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Item */
class ItemResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item_code' => $this->item_code,
            'pos_shortcut' => $this->station_shortcut === null ? null : (string) $this->station_shortcut,
            'can_edit' => match ($request->user()?->role) {
                UserRole::Manager => true,
                UserRole::Production => $this->resource->canEditInProduction($request->user()),
                default => true,
            },
            'name' => $this->name,
            'units_backup' => $this->units_backup,
            'unit' => $this->unit,
            'is_active' => $this->is_active,
            'approval_status' => $this->approval_status,
            'created_by_id' => $this->created_by_id,
            'requested_by_station_id' => $this->requested_by_station_id,
            'approved_by_id' => $this->approved_by_id,
            'approved_at' => $this->approved_at,
        ];
    }
}
