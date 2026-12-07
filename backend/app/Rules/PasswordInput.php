<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordInput implements ValidationRule
{
    public function __construct(private int $maxBytes = 72) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || str_contains($value, "\0")) {
            $fail('The :attribute must be text without null characters.');
        } elseif (strlen($value) > $this->maxBytes) {
            // bcrypt only uses the first 72 bytes of a new password.
            $fail('The :attribute is too long. Use fewer characters; emoji and accented letters use more space.');
        }
    }
}
