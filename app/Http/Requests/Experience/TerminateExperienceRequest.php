<?php

namespace App\Http\Requests\Experience;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TerminateExperienceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('experience.terminate') ?? false;
    }

    public function rules(): array
    {
        return [
            'termination_date'    => ['required', 'date', 'before_or_equal:today'],
            'termination_type'    => ['required', Rule::in([
                'resignation', 'dismissal_for_cause', 'redundancy',
                'retirement', 'end_of_contract', 'mutual_agreement',
                'death', 'other',
            ])],
            'reason'              => ['required', 'string', 'max:5000'],
            'remarks'             => ['nullable', 'string', 'max:5000'],
        ];
    }
}
