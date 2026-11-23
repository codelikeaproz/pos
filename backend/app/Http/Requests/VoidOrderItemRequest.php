<?php

namespace App\Http\Requests;

class VoidOrderItemRequest extends VoidOrderRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'quantity' => ['required', 'string', 'regex:/^\d{1,9}(\.\d{1,2})?$/', 'not_in:0,0.0,0.00'],
        ];
    }
}
