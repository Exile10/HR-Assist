<?php

namespace App\Http\Requests\Profile;

use App\Rules\KenyanNationalIdRule;
use App\Support\KenyanNationalId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        $user = $this->user();

        return [
            'first_name'  => ['required', 'string', 'max:96'],
            'last_name'   => ['required', 'string', 'max:96'],
            'email'       => ['required', 'email', 'max:191',
                Rule::unique('users', 'email')->ignore($user->id)],
            'phone'       => ['nullable', 'string', 'max:32'],
            'national_id' => $user->isNidLocked()
                ? ['nullable', function ($a, $v, $fail) use ($user) {
                    if ($v && !KenyanNationalId::equals($user->national_id, $v)) {
                        $fail('Your National ID is locked after verification and cannot be changed here.');
                    }
                }]
                : ['nullable', 'string', new KenyanNationalIdRule()],
            'timezone'    => ['nullable', 'string', 'max:64'],
            'locale'      => ['nullable', 'string', 'max:8'],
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
