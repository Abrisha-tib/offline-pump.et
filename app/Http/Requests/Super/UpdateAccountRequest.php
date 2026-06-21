<?php

namespace App\Http\Requests\Super;

use App\Models\User;
use App\Http\Requests\BaseFormRequest;

class UpdateAccountRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user();
        $ignoreId = $user->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', function (string $attribute, mixed $value, \Closure $fail) use ($ignoreId) {
                // Standard unique:users,email uses raw SQL that can't match encrypted ciphertext.
                $needle = strtolower((string) $value);
                $exists = User::query()
                    ->where('id', '!=', $ignoreId)
                    ->get()
                    ->contains(fn (User $u) => strtolower((string) $u->email) === $needle);
                if ($exists) {
                    $fail('The email has already been taken.');
                }
            }],

            'current_password' => ['required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'string', 'min:12', 'confirmed'],
        ];
    }
}
