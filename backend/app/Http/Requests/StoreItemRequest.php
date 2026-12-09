<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;

class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['item_code', 'name', 'units_backup'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $this->merge([$field => Item::uppercase($value)]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'item_code' => ['required', 'string', 'max:100', 'unique:items,item_code'],
            'pos_shortcut' => $this->user()->role === UserRole::Production || $this->routeIs('production-product-requests.store')
                ? ['missing']
                : ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'shortcut_station_id' => $this->user()->role === UserRole::Admin ? ['sometimes', 'required', 'integer', 'exists:stations,id'] : ['missing'],
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['prohibited'],
            'units_backup' => ['required', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:20'],
            'reorder_point' => ['prohibited'],
            'price' => ['prohibited'],
            'initial_selling_price' => $this->user()->role === UserRole::Costing
                ? ['nullable', ...StorePriceRequest::AMOUNT_RULES]
                : ['missing'],
            'is_active' => $this->routeIs('production-product-requests.store') ? ['missing'] : ['sometimes', 'boolean'],
            'approval_status' => ['prohibited'],
            'created_by_id' => ['prohibited'],
            'requested_by_station_id' => ['prohibited'],
            'approved_by_id' => ['prohibited'],
            'approved_at' => ['prohibited'],
        ];
    }
}
