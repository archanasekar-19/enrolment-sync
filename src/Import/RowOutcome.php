<?php

declare(strict_types=1);

namespace EnrolmentSync\Import;

/** The preview decision for one row: what will happen, why, and the details a person needs. */
final readonly class RowOutcome
{
    /** @param list<string> $messages */
    public function __construct(
        public int $line,
        public Action $action,
        public Reason $reason,
        public ?Enrolment $enrolment = null,
        public array $messages = [],
    ) {
    }
}