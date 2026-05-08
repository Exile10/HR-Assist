<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('companies.update') ?? false;
    }

    public function rules(): array
    {
        $id = $this->route('company')->id ?? null;

        return [
            'legal_name'           => ['sometimes', 'string', 'max:191'],
            'trading_name'         => ['nullable', 'string', 'max:191'],
            'registration_number'  => ['sometimes', 'string', 'max:64',
                Rule::unique('companies', 'registration_number')->ignore($id)],
            'tax_id'               => ['nullable', 'string', 'max:64',
                Rule::unique('companies', 'tax_id')->ignore($id)],
            'industry'             => ['nullable', 'string', 'max:128'],
            'country'              => ['nullable', 'string', 'size:2'],
            'city'                 => ['nullable', 'string', 'max:128'],
            'address'              => ['nullable', 'string', 'max:255'],
            'contact_email'        => ['nullable', 'email', 'max:191'],
            'contact_phone'        => ['nullable', 'string', 'max:32'],
            'website'              => ['nullable', 'url', 'max:191'],
        ];
    }
}
