<?php

namespace App\Http\Requests;

use App\Services\StationAccessService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRefundRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');
        app(StationAccessService::class)->authorize($this->user(), $order->station_id);

        return true;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => [$this->routeIs('refunds.preview') ? 'prohibited' : 'required', 'uuid'],
            'reason' => [$this->routeIs('refunds.preview') ? 'sometimes' : 'required', 'string', 'max:500'],
            'preview_token' => ['sometimes', 'required', 'regex:/^(?:\d{10,12}\.)?[a-f0-9]{64}$/D'],
            'funding_source' => ['sometimes', 'nullable', 'string', 'max:64'],
            'scope' => ['required', Rule::in(['FULL', 'PARTIAL'])],
            'items' => ['required_if:scope,PARTIAL', 'array', 'list', 'max:100'],
            'items.*' => ['array:order_item_id,quantity,restock_quantity'],
            'items.*.order_item_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.quantity' => ['required_if:scope,PARTIAL', 'prohibited_if:scope,FULL', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'],
            'items.*.restock_quantity' => ['required_if:scope,FULL', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'],
        ];
    }
}
