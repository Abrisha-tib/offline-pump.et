<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;

class ReportFilterRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'payment_status' => ['nullable', 'string', 'max:50'],
            'channel' => ['nullable', 'string', 'max:50'],
            'customer_id' => ['nullable'],
            'bill_status' => ['nullable', 'string', 'max:50'],
        ];
    }
}
