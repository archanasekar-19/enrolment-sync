<?php

declare(strict_types=1);

namespace EnrolmentSync\Validation;

use EnrolmentSync\Import\Reason;

/** One thing wrong with a row: which reason code, which column, and a message a person can act on. */
final readonly class Problem
{
    public function __construct(
        public Reason $reason,
        public string $field,
        public string $message,
    ) {
    }
}