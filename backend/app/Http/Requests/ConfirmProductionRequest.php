<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmProductionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'confirmationNote' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.quantityConfirmed' => ['required', 'numeric', 'min:0', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'items.*.confirmationNote' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
