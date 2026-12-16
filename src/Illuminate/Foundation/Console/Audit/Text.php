<?php

namespace Illuminate\Foundation\Console\Audit;

use function is_string;

/**
 * Cleans text from outside before it reaches a terminal.
 */
final class Text
{
    /**
     * Replace C0 and C1 control characters and the characters that change the text direction.
     *
     * Returns null for anything that is not text, and for text with nothing left in it.
     */
    public static function clean(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim((string) preg_replace(
            '/[\x{00}-\x{1F}\x{7F}-\x{9F}\x{061C}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]+/u', ' ', $value,
        ));

        return $value === '' ? null : $value;
    }
}
