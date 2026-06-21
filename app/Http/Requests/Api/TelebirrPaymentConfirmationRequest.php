<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class TelebirrPaymentConfirmationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'merch_order_id' => ['nullable', 'string', 'max:100'],
            'payment_order_id' => ['nullable', 'string', 'max:100'],
            'trans_id' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:50'],
            'sign' => ['nullable', 'string', 'max:5000'],
            'merchant_id' => ['nullable', 'string', 'max:100'],
            'timestamp' => ['nullable', 'integer'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'bill_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'ack' => false,
                'reason' => 'validation_failed',
                'errors' => $validator->errors(),
            ], 400)
        );
    }
}
