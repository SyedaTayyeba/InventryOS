<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            // A user's email is unique per-company, not globally, so login needs
            // to know which company to check against.
            'company_slug' => ['required', 'string', 'exists:companies,slug'],
            'device_name' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
