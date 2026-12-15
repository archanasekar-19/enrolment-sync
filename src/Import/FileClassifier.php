<?php

declare(strict_types=1);

namespace EnrolmentSync\Import;

use EnrolmentSync\Csv\CsvReader;
use EnrolmentSync\Validation\Problem;
use EnrolmentSync\Validation\RowValidator;

/**
 * Decides what happens to every row by looking at the file alone.
 *
 * The file is read twice, row by row, so memory does not grow with the file:
 *  - pass 1 records which roles each (email, course) pair has, so pass 2 can mark
 *    every row of a role conflict, including the first one;
 *  - pass 2 validates each row and classifies it.
 * Only small fixed-size keys are kept between rows, never the rows themselves.
 */
final class FileClassifier
{
    private const ROLE_BITS = ['student' => 1, 'teacher' => 2, 'assistant' => 4];

    public function __construct(
        private readonly RowValidator $validator = new RowValidator(),
    ) {
    }

    /**
     * The first pass runs straight away, so a missing or broken file is reported
     * before any output is written. The second pass runs as the caller iterates.
     *
     * @return \Generator<int, RowOutcome>
     */
    public function classify(string $path): \Generator
    {
        $rolesByPair = $this->collectRoles($path);

        return $this->outcomes(CsvReader::open($path), $rolesByPair);
    }

    /**
     * @param array<string, int> $rolesByPair
     *
     * @return \Generator<int, RowOutcome>
     */
    private function outcomes(CsvReader $reader, array $rolesByPair): \Generator
    {
        /** @var array<string, int> $firstLine */
        $firstLine = [];
        /** @var array<string, int> $firstUpdatedAt */
        $firstUpdatedAt = [];
        foreach ($reader->rows() as $row) {
            $result = $this->validator->validate($row);
            $enrolment = $result->enrolment;

            if ($enrolment === null) {
                yield new RowOutcome(
                    $row->line,
                    Action::Skip,
                    $result->reason(),
                    null,
                    array_map(static fn (Problem $problem): string => $problem->message, $result->problems),
                );
                continue;
            }

            $pair = self::pairKey($enrolment);
            $roles = $rolesByPair[$pair];
            if (self::hasSeveralRoles($roles)) {
                yield new RowOutcome($row->line, Action::Conflict, Reason::RoleConflictInFile, $enrolment, [sprintf(
                    '%s has more than one role in %s in this file (%s)',
                    $enrolment->email,
                    $enrolment->courseCode,
                    implode(', ', self::roleNames($roles)),
                )]);
                continue;
            }

                        $key = $pair; // one role per pair here, so (email, course) also identifies (email, course, role)
            $updatedAt = $enrolment->sourceUpdatedAt->getTimestamp();
            if (isset($firstLine[$key])) {
                $isOlder = $updatedAt < $firstUpdatedAt[$key];
                yield new RowOutcome(
                    $row->line,
                    Action::Skip,
                    $isOlder ? Reason::StaleSource : Reason::DuplicateInFile,
                    $enrolment,
                    [sprintf(
                        $isOlder
                            ? 'same email, course and role as line %d, which has a newer source_updated_at'
                            : 'same email, course and role as line %d, which is used instead',
                        $firstLine[$key],
                    )],
                );
                continue;
            }

            $firstLine[$key] = $row->line;
            $firstUpdatedAt[$key] = $updatedAt;

            yield new RowOutcome($row->line, Action::Create, Reason::Ok, $enrolment);
        }
    }

    /** @return array<string, int> pair key => bitmask of roles seen for that pair */
    private function collectRoles(string $path): array
    {
        $roles = [];
        foreach (CsvReader::open($path)->rows() as $row) {
            $enrolment = $this->validator->validate($row)->enrolment;
            if ($enrolment === null) {
                continue; // invalid rows take no part in the in-file checks
            }
            $pair = self::pairKey($enrolment);
            $roles[$pair] = ($roles[$pair] ?? 0) | self::ROLE_BITS[$enrolment->role];
        }

        return $roles;
    }

    /**
     * A 16-byte hash instead of the full "email + course" text keeps the lookup
     * tables small for files with hundreds of thousands of rows.
     */
    private static function pairKey(Enrolment $enrolment): string
    {
        return hash('xxh128', $enrolment->email . "\0" . $enrolment->courseCode, true);
    }

    private static function hasSeveralRoles(int $bits): bool
    {
        return ($bits & ($bits - 1)) !== 0;
    }

    /** @return list<string> */
    private static function roleNames(int $bits): array
    {
        return array_keys(array_filter(self::ROLE_BITS, static fn (int $bit): bool => ($bits & $bit) !== 0));
    }
}