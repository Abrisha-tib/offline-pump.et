<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rules\Password;

class UpdateAccountRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $strong = Password::min(12)
            ->letters()
            ->mixedCase()
            ->numbers()
            ->symbols()
            ->uncompromised();

        return [
            'name' => ['required', 'string', 'max:255'],
            'locale' => ['nullable', 'string', 'in:en,am'],
            'current_password' => ['required_with:new_password', 'current_password'],
            'new_password' => ['nullable', $strong, 'confirmed'],
        ];
    }
}
