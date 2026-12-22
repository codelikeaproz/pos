<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_int($shortcut = $this->input('pos_shortcut'))) {
            $this->merge(['pos_shortcut' => (string) $shortcut]);
        }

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
            'item_code' => [
                'required',
                'string',
                'max:100',
                Rule::unique('items', 'item_code')->ignore($this->route('item')),
            ],
            'pos_shortcut' => $this->user()->role === UserRole::Production ? ['missing'] : [
                'nullable',
                'required_with:shortcut_station_id',
                ...StoreItemRequest::SHORTCUT_RULES,
            ],
            'shortcut_station_id' => $this->user()->role === UserRole::Production
                ? ['missing']
                : ['sometimes', 'required', 'integer', 'exists:stations,id'],
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['prohibited'],
            'units_backup' => ['required', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:20'],
            'reorder_point' => ['prohibited'],
            'price' => ['prohibited'],
            'initial_selling_price' => ['missing'],
            'is_active' => ['sometimes', 'boolean'],
            'approval_status' => ['prohibited'],
            'created_by_id' => ['prohibited'],
            'requested_by_station_id' => ['prohibited'],
            'approved_by_id' => ['prohibited'],
            'approved_at' => ['prohibited'],
        ];
    }
}
