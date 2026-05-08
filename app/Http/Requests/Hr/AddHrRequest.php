<?php

namespace App\Http\Requests\Hr;

use App\Rules\KenyanNationalIdRule;
use Illuminate\Foundation\Http\FormRequest;

class AddHrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('hr.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'first_name'    => ['required', 'string', 'max:96'],
            'last_name'     => ['required', 'string', 'max:96'],
            'email'         => ['required', 'email', 'max:191'],
            'phone'         => ['nullable', 'string', 'max:32'],
            'national_id'   => ['nullable', 'string', new KenyanNationalIdRule()],
            'staff_number'  => ['nullable', 'string', 'max:64'],
            'job_title'     => ['nullable', 'string', 'max:128'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
        ];
    }
}
