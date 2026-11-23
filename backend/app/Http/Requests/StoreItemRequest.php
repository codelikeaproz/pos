<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'item_code' => ['required', 'string', 'max:100', 'unique:items,item_code'],
            'pos_shortcut' => ['nullable', 'integer', 'min:1', 'unique:items,pos_shortcut'],
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['prohibited'],
            'units_backup' => ['required', 'string', 'max:50'],
            'unit' => ['required', 'string', 'max:20'],
            'reorder_point' => ['prohibited'],
            'price' => ['required', 'numeric', 'min:0', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
