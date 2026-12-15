<?php

declare(strict_types=1);

namespace EnrolmentSync\Import;

use DateTimeImmutable;

/** A valid, normalised enrolment. All timestamps are in UTC. */
final readonly class Enrolment
{
    public function __construct(
        public string $email,
        public string $firstName,
        public string $lastName,
        public string $courseCode,
        public string $role,
        public string $status,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public DateTimeImmutable $sourceUpdatedAt,
    ) {
    }
}