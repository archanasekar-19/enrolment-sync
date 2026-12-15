<?php

declare(strict_types=1);

namespace EnrolmentSync\Validation;

/** Whitespace clean-up shared by every normaliser. */
final class Text
{
    /** Ordinary whitespace plus the invisible kinds spreadsheets leave behind (no-break, zero-width, BOM). */
    private const SPACE = '[\s\x{00A0}\x{200B}\x{FEFF}]';

    /** Trims both ends and collapses runs of inner whitespace to one space. */
    public static function clean(string $value): string
    {
        $value = preg_replace('/^' . self::SPACE . '+|' . self::SPACE . '+$/u', '', $value) ?? $value;

        return preg_replace('/' . self::SPACE . '+/u', ' ', $value) ?? $value;
    }
}