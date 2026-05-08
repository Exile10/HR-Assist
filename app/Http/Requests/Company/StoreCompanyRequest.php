<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('companies.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'legal_name'           => ['required', 'string', 'max:191'],
            'trading_name'         => ['nullable', 'string', 'max:191'],
            'registration_number'  => ['required', 'string', 'max:64', 'unique:companies,registration_number'],
            'tax_id'               => ['nullable', 'string', 'max:64', 'unique:companies,tax_id'],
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
