<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $rule = Password::min(12)->mixedCase()->numbers()->symbols();
        if (app()->isProduction()) $rule = $rule->uncompromised();

        return [
            'current_password' => ['required', 'string', function ($attr, $value, $fail) {
                if (!Hash::check($value, $this->user()->password)) {
                    $fail('Current password is incorrect.');
                }
            }],
            'password' => ['required', 'confirmed', $rule],
        ];
    }
}
