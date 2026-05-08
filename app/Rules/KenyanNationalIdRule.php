<?php

namespace App\Rules;

use App\Support\KenyanNationalId;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class KenyanNationalIdRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || !KenyanNationalId::isValidFormat($value)) {
            $fail('The :attribute must be a valid Kenyan National ID (7–8 digits).');
        }
    }
}
