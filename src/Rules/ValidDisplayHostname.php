<?php

namespace CustomDisplayAddress\Rules;

use Closure;
use CustomDisplayAddress\Support\DisplayHostname;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidDisplayHostname implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! DisplayHostname::isValidInput($value)) {
            $fail(DisplayHostname::invalidMessage());
        }
    }
}
