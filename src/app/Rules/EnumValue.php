<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EnumValue implements ValidationRule
{
    public function __construct(protected string $enumClass) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $videoId = in_array($value, $this->enumClass::values());

        if (!$videoId) {
            $fail('The :attribute must be a valid status.');
        }

        $validValues = array_map(
            fn($case) => $case->value(),
            $this->enumClass::cases()
        );

        if (!in_array($value, $validValues)) {
            $fail('The :attribute must be a valid value.');
        }
    }
}
