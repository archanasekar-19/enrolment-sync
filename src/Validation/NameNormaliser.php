<?php

declare(strict_types=1);

namespace EnrolmentSync\Validation;

final class NameNormaliser
{
    /**
     * Cleans whitespace. Names typed entirely in one case ("SOFIA", "o'brien") are
     * title-cased; mixed-case names ("McDonald", "van der Berg") are kept as written,
     * because their capitals are probably deliberate.
     */
    public function normalise(string $name): string
    {
        $name = Text::clean($name);

        $isSingleCase = $name === mb_strtoupper($name) || $name === mb_strtolower($name);
        if (!$isSingleCase) {
            return $name;
        }

        $name = mb_convert_case(mb_strtolower($name), MB_CASE_TITLE);

        // "O'brien" -> "O'Brien": capitalise after a one-letter prefix and an apostrophe.
        return preg_replace_callback(
            "/\\b(\\p{L}')(\\p{Ll})/u",
            static fn (array $m): string => $m[1] . mb_strtoupper($m[2]),
            $name,
        ) ?? $name;
    }
}