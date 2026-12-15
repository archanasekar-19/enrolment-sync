<?php

declare(strict_types=1);

namespace EnrolmentSync\Import;

/**
 * What the database already holds for one (email, course): the person always,
 * and their enrolment in that course if there is one. Timestamps are Unix seconds (UTC).
 */
final readonly class StoredRecord
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public int $personUpdatedAt,
        public ?string $role = null,
        public ?string $status = null,
        public ?int $startsAt = null,
        public ?int $endsAt = null,
        public ?int $updatedAt = null,
    ) {
    }

    public function hasEnrolment(): bool
    {
        return $this->role !== null;
    }
}