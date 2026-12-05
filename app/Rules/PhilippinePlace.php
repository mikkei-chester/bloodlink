<?php

namespace App\Rules;

use App\Support\PhilippinePlaces;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A city field must name a Philippine city or municipality on the list (App\Support\PhilippinePlaces).
 * Save PhilippinePlaces::find($value), the listed name, rather than what was typed.
 */
class PhilippinePlace implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || PhilippinePlaces::find($value) === null) {
            $fail('Choose a city or municipality from the list, for example Panabo City.');
        }
    }
}
