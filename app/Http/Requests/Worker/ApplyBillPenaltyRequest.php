<?php

namespace App\Http\Requests\Worker;

use App\Http\Requests\BaseFormRequest;

class ApplyBillPenaltyRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasRole('worker');
    }

    public function rules(): array
    {
        return [
            'penalty_amount' => 'required|numeric|min:0',
        ];
    }
}
