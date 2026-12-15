<?php

declare(strict_types=1);

namespace EnrolmentSync\Validation;

final class EmailNormaliser
{
    /** Lower-cased and trimmed, so "  Ana@X.NZ " and "ana@x.nz" are the same person. */
    public function normalise(string $email): string
    {
        return mb_strtolower(Text::clean($email));
    }

    public function isValid(string $normalisedEmail): bool
    {
        return filter_var($normalisedEmail, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE) !== false;
    }
}