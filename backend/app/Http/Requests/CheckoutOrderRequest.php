<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.itemId' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'string', 'regex:/^\d{1,9}(\.\d{1,2})?$/', 'not_in:0,0.0,0.00'],
            'items.*.expectedUnitPrice' => ['required', 'string', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'paymentMethod' => ['required', Rule::in(['cash', 'credit'])],
            'transactionType' => ['nullable', Rule::in(['SALE', 'MISC'])],
            'miscReferenceNumber' => ['nullable', 'required_if:transactionType,MISC', 'string', 'max:100'],
            'miscPayerName' => ['nullable', 'required_if:transactionType,MISC', 'string', 'max:255'],
            'miscDescription' => ['nullable', 'required_if:transactionType,MISC', 'string', 'max:500'],
            'cashReceived' => ['required_if:paymentMethod,cash', 'nullable', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'customerId' => ['required_if:paymentMethod,credit', 'nullable', 'integer', 'exists:customers,id'],
            'customerCount' => ['nullable', 'required_with:seniorCount', 'integer', 'min:1'],
            'seniorCount' => ['nullable', 'required_with:customerCount', 'integer', 'min:1', 'lte:customerCount'],
            'seniorName' => ['nullable', 'required_with:seniorCount', 'string', 'max:255'],
            'seniorIdNumber' => ['nullable', 'required_with:seniorCount', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.min' => 'Add at least one item before payment.',
            'items.*.itemId.distinct' => 'Each item may appear only once in an order.',
            'items.*.quantity.regex' => 'Quantity must be positive and use no more than two decimal places.',
            'items.*.expectedUnitPrice.regex' => 'Expected price must have no more than two decimal places.',
            'paymentMethod.in' => 'Select Cash or Credit / Utang.',
            'miscReferenceNumber.required_if' => 'Enter the MISC Reference Number.',
            'miscPayerName.required_if' => 'Enter the MISC Organization / Payer.',
            'miscDescription.required_if' => 'Enter the MISC Description.',
            'cashReceived.regex' => 'Cash received must be a valid amount with no more than two decimal places.',
            'seniorCount.lte' => 'Number of Senior Citizens cannot exceed Number of Customers.',
        ];
    }
}
