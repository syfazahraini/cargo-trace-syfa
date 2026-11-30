<?php

namespace App\Support;

use BackedEnum;

/** Translated, human-readable label for enum values (statuses, modes, severities, ...). */
class Label
{
    public static function of(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        $value = (string) $value;
        $key = 'enum.'.$value;
        $translated = __($key);

        return $translated === $key ? str_replace('_', ' ', $value) : $translated;
    }
}
