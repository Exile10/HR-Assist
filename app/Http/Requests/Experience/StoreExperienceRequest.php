<?php

namespace App\Http\Requests\Experience;

use App\Rules\KenyanNationalIdRule;
use App\Support\KenyanNationalId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExperienceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('experience.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'national_id'        => ['required', 'string', new KenyanNationalIdRule()],
            'first_name'         => ['required', 'string', 'max:96'],
            'last_name'          => ['required', 'string', 'max:96'],
            'department_id'      => ['nullable', 'integer', 'exists:departments,id'],
            'job_title'          => ['required', 'string', 'max:191'],
            'employment_type'    => ['required', Rule::in([
                'full_time', 'part_time', 'contract', 'internship',
                'temporary', 'consultant', 'volunteer',
            ])],
            'start_date'         => ['required', 'date'],
            'end_date'           => ['nullable', 'date', 'after_or_equal:start_date'],
            'responsibilities'   => ['nullable', 'string', 'max:5000'],
            'skills'             => ['nullable', 'array'],
            'skills.*'           => ['string', 'max:64'],
            'employment_status'  => ['nullable', Rule::in(['active', 'on_leave', 'ended'])],
            'supervisor_name'    => ['nullable', 'string', 'max:191'],
            'supervisor_contact' => ['nullable', 'string', 'max:191'],
            'location'           => ['nullable', 'string', 'max:191'],
            'salary_currency'    => ['nullable', 'string', 'size:3'],
            'salary_min'         => ['nullable', 'numeric', 'min:0'],
            'salary_max'         => ['nullable', 'numeric', 'gte:salary_min'],
            'performance_notes'  => ['nullable', 'string', 'max:5000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('national_id')) {
            $this->merge(['national_id' => KenyanNationalId::normalize($this->input('national_id'))]);
        }
    }
}
