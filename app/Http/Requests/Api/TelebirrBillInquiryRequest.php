<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\BaseFormRequest;

class TelebirrBillInquiryRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reference_code' => ['required', 'string', 'max:100'],
        ];
    }
}
