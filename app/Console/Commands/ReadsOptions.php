<?php

namespace App\Console\Commands;

/**
 * Symfony Console 8.2 types an option as any scalar, an array or null. These read one as text.
 */
trait ReadsOptions
{
    private function textOption(string $name, string $default = ''): string
    {
        $value = $this->option($name);

        return is_string($value) ? $value : (is_int($value) || is_float($value) ? (string) $value : $default);
    }
}
