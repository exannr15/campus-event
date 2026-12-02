<?php

declare(strict_types=1);

namespace App\Support;

trait SanitizesInput
{
    /**
     * Strip HTML tags dan trim spasi untuk mencegah Stored XSS pada field string.
     *
     * @param  array<int, string>  $fields
     */
    protected function sanitizeStrings(array $fields): void
    {
        $sanitized = [];

        foreach ($fields as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $sanitized[$field] = trim(strip_tags($value));
            }
        }

        if ($sanitized !== []) {
            $this->merge($sanitized);
        }
    }
}
