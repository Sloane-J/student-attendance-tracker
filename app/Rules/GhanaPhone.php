<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class GhanaPhone implements ValidationRule
{
    /**
     * Accept a Ghana number starting with 0 or +233, followed by 9 digits.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^(\+233|0)\d{9}$/', self::clean($value))) {
            $fail('Enter a Ghana phone number, like 0244123456 or +233244123456.');
        }
    }

    /**
     * Turn a local number like 0244123456 into +233244123456 for storage.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $clean = self::clean($value);

        return str_starts_with($clean, '0')
            ? '+233'.substr($clean, 1)
            : $clean;
    }

    /**
     * Remove spaces, dashes and brackets people often type.
     */
    private static function clean(string $value): string
    {
        return preg_replace('/[\s\-()]/', '', $value);
    }
}