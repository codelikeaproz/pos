<?php

namespace App\Http\Requests;

class VoidOrderItemsRequest extends VoidOrderRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.orderItemId' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'string', 'regex:/^\d{1,9}(\.\d{1,2})?$/', 'not_in:0,0.0,0.00'],
        ];
    }
}
