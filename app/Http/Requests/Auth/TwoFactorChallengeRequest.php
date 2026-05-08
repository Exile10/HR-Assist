<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class TwoFactorChallengeRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'code'          => ['required_without:recovery_code', 'string', 'size:6'],
            'recovery_code' => ['required_without:code', 'string', 'max:32'],
        ];
    }
}
