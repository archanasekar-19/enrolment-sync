<?php

declare(strict_types=1);

namespace EnrolmentSync\Validation;

use EnrolmentSync\Import\Enrolment;
use EnrolmentSync\Import\Reason;

final readonly class ValidationResult
{
    /** @param list<Problem> $problems */
    private function __construct(
        public int $line,
        public ?Enrolment $enrolment,
        public array $problems,
    ) {
    }

    public static function valid(int $line, Enrolment $enrolment): self
    {
        return new self($line, $enrolment, []);
    }

    /** @param non-empty-list<Problem> $problems */
    public static function invalid(int $line, array $problems): self
    {
        return new self($line, null, $problems);
    }

    public function isValid(): bool
    {
        return $this->enrolment !== null;
    }

    /** The reason code reported for the row: the first problem found, or ok. */
    public function reason(): Reason
    {
        return $this->problems[0]->reason ?? Reason::Ok;
    }
}