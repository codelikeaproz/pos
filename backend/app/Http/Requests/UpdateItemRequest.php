<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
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
            'pos_shortcut' => [
                'nullable',
                'integer',
                'min:1',
                Rule::unique('items', 'pos_shortcut')->ignore($this->route('item')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['prohibited'],
            'units_backup' => ['required', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:20'],
            'reorder_point' => ['prohibited'],
            'price' => ['prohibited'],
            'is_active' => ['sometimes', 'boolean'],
            'approval_status' => ['prohibited'],
            'created_by_id' => ['prohibited'],
            'requested_by_station_id' => ['prohibited'],
            'approved_by_id' => ['prohibited'],
            'approved_at' => ['prohibited'],
        ];
    }
}
