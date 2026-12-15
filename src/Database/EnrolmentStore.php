<?php

declare(strict_types=1);

namespace EnrolmentSync\Database;

use EnrolmentSync\Import\Enrolment;
use EnrolmentSync\Import\StoredRecord;
use PDO;

/** All SQL for reading and writing people and enrolments. */
final class EnrolmentStore
{
    public function __construct(
        private readonly PDO $pdo,
    ) {
    }

    public static function key(string $email, string $courseCode): string
    {
        return $email . "\0" . $courseCode;
    }

    /**
     * One query for a whole batch of rows instead of one query per row.
     *
     * @param list<Enrolment> $enrolments
     *
     * @return array<string, StoredRecord> keyed by self::key(email, course)
     */
    public function findExisting(array $enrolments): array
    {
        if ($enrolments === []) {
            return [];
        }

        $keys = array_map(
            static fn (Enrolment $e): array => ['email' => $e->email, 'course_code' => $e->courseCode],
            $enrolments,
        );

        $statement = $this->pdo->prepare(<<<'SQL'
            SELECT k.email, k.course_code,
                   p.first_name, p.last_name,
                   extract(epoch FROM p.source_updated_at)::bigint AS person_updated_at,
                   e.role, e.status,
                   extract(epoch FROM e.starts_at)::bigint         AS starts_at,
                   extract(epoch FROM e.ends_at)::bigint           AS ends_at,
                   extract(epoch FROM e.source_updated_at)::bigint AS updated_at
            FROM json_to_recordset(CAST(:keys AS json)) AS k(email text, course_code text)
            JOIN people p ON p.email = k.email
            LEFT JOIN enrolments e ON e.person_id = p.id AND e.course_code = k.course_code
            SQL);
        $statement->execute(['keys' => json_encode($keys, JSON_THROW_ON_ERROR)]);

        $found = [];
        foreach ($statement as $row) {
            $found[self::key($row['email'], $row['course_code'])] = new StoredRecord(
                firstName: $row['first_name'],
                lastName: $row['last_name'],
                personUpdatedAt: (int) $row['person_updated_at'],
                role: $row['role'],
                status: $row['status'],
                startsAt: $row['starts_at'] === null ? null : (int) $row['starts_at'],
                endsAt: $row['ends_at'] === null ? null : (int) $row['ends_at'],
                updatedAt: $row['updated_at'] === null ? null : (int) $row['updated_at'],
            );
        }

        return $found;
    }
}