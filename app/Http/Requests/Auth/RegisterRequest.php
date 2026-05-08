<?php

namespace App\Http\Requests\Auth;

use App\Rules\KenyanNationalIdRule;
use App\Support\KenyanNationalId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $password = Password::min(12)->mixedCase()->numbers()->symbols();
        // HIBP check requires outbound HTTP — keep it for prod only.
        if (app()->isProduction()) {
            $password = $password->uncompromised();
        }

        return [
            'first_name'  => ['required', 'string', 'max:96'],
            'last_name'   => ['required', 'string', 'max:96'],
            'email'       => ['required', 'email:rfc', 'max:191', 'unique:users,email'],
            'phone'       => ['nullable', 'string', 'max:32'],
            'national_id' => ['nullable', 'string', new KenyanNationalIdRule()],
            'password'    => ['required', 'confirmed', $password],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('national_id')) {
            $this->merge(['national_id' => KenyanNationalId::normalize($this->input('national_id'))]);
        }
        if ($this->filled('email')) {
            $this->merge(['email' => strtolower((string) $this->input('email'))]);
        }
    }
}
