<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePriceRequest extends FormRequest
{
    public const AMOUNT_RULES = ['numeric', 'gt:0', 'regex:/^\d{1,8}(\.\d{1,2})?$/'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'station_id' => ['nullable', 'integer', 'exists:stations,id'],
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'amount' => ['required', ...self::AMOUNT_RULES],
        ];
    }
}
