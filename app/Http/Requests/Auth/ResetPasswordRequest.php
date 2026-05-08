<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $password = Password::min(12)->mixedCase()->numbers()->symbols();
        if (app()->isProduction()) {
            $password = $password->uncompromised();
        }

        return [
            'token'    => ['required', 'string'],
            'email'    => ['required', 'email', 'max:191'],
            'password' => ['required', 'confirmed', $password],
        ];
    }
}
