<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public static function identityRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
        ];
    }

    public function rules(): array
    {
        return self::identityRules($this->user()) + [
            'current_password' => [Rule::requiredIf($this->email !== $this->user()->email), 'nullable', 'current_password'],
        ];
    }
}
