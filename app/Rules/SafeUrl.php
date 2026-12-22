<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class SafeUrl implements ValidationRule
{
    /**
     * Validate that a URL uses only http, https, or a safe root-relative path.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if (! is_string($value)) {
            $fail('Tautan tidak valid.');
            return;
        }

        $trimmed = trim($value);
        $decoded = html_entity_decode($trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = preg_replace('/[\x00-\x1F\x7F\s]+/', '', $decoded) ?? '';

        if ($clean === '') {
            return;
        }

        // Allow internal anchor or root-relative path (but disallow protocol-relative //)
        if ($clean === '#' || (str_starts_with($clean, '/') && ! str_starts_with($clean, '//'))) {
            return;
        }

        if (preg_match('#^https?://#i', $trimmed) && filter_var($trimmed, FILTER_VALIDATE_URL) !== false) {
            return;
        }

        $fail('Tautan harus menggunakan protokol https://, http://, atau path internal yang diawali /.');
    }

    /**
     * Helper check for inline sanitization.
     */
    public static function isSafe(?string $url): bool
    {
        if ($url === null || trim($url) === '') {
            return false;
        }

        $trimmed = trim($url);
        $decoded = html_entity_decode($trimmed, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $clean = preg_replace('/[\x00-\x1F\x7F\s]+/', '', $decoded) ?? '';

        if (str_starts_with($clean, '/') && ! str_starts_with($clean, '//')) {
            return true;
        }

        return (bool) preg_match('#^https?://#i', $trimmed) && filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
    }
}
