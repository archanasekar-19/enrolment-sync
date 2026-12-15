<?php

declare(strict_types=1);

namespace EnrolmentSync\Validation;

use DateTimeImmutable;
use EnrolmentSync\Csv\CsvReader;
use EnrolmentSync\Csv\RawRow;
use EnrolmentSync\Import\Enrolment;
use EnrolmentSync\Import\Reason;

/**
 * Checks one row on its own (no knowledge of other rows or the database)
 * and, if it is valid, returns it normalised.
 *
 * Every problem is collected so the rejects report can list them all. The row's
 * reason code is the first one found, in this order: missing_field, invalid_email,
 * bad_date, ends_before_start.
 */
final class RowValidator
{

    private const ROLES = ['student', 'teacher', 'assistant'];
    private const STATUSES = ['active', 'suspended'];
    public function __construct(
        private readonly EmailNormaliser $emails = new EmailNormaliser(),
        private readonly NameNormaliser $names = new NameNormaliser(),
        private readonly LocalDateParser $dates = new LocalDateParser(),
    ) {
    }

    public function validate(RawRow $row): ValidationResult
    {
        $problems = [];

        
        if ($row->structuralProblem !== null) {
            return ValidationResult::invalid($row->line, [
                new Problem(Reason::MissingField, '*', $row->structuralProblem),
            ]);
        }

        foreach (CsvReader::COLUMNS as $column) {
            if (Text::clean($row->get($column)) === '') {
                $problems[] = new Problem(Reason::MissingField, $column, sprintf('%s is empty', $column));
            }
        }
        $missing = array_column($problems, 'field');
        $present = static fn (string $column): bool => !in_array($column, $missing, true);

        $email = $this->emails->normalise($row->get('email'));
        if ($present('email') && !$this->emails->isValid($email)) {
            $problems[] = new Problem(Reason::InvalidEmail, 'email', sprintf('"%s" is not a valid email address', $email));
        }

        $role = mb_strtolower(Text::clean($row->get('role')));
        if ($present('role') && !in_array($role, self::ROLES, true)) {
            $problems[] = new Problem(Reason::MissingField, 'role', sprintf(
                'role "%s" is not one of: %s',
                $row->get('role'),
                implode(', ', self::ROLES),
            ));
        }

        $status = mb_strtolower(Text::clean($row->get('status')));
        if ($present('status') && !in_array($status, self::STATUSES, true)) {
            $problems[] = new Problem(Reason::MissingField, 'status', sprintf(
                'status "%s" is not one of: %s',
                $row->get('status'),
                implode(', ', self::STATUSES),
            ));
        }

        $startsAt = $present('starts_at') ? $this->date($row, 'starts_at', false, $problems) : null;
        $endsAt = $present('ends_at') ? $this->date($row, 'ends_at', true, $problems) : null;
        $updatedAt = $present('source_updated_at') ? $this->date($row, 'source_updated_at', false, $problems) : null;

        if ($startsAt !== null && $endsAt !== null && $endsAt < $startsAt) {
            $problems[] = new Problem(Reason::EndsBeforeStart, 'ends_at', sprintf(
                'ends_at (%s) is before starts_at (%s)',
                Text::clean($row->get('ends_at')),
                Text::clean($row->get('starts_at')),
            ));
        }

        if ($problems !== []) {
            usort($problems, static fn (Problem $a, Problem $b): int => self::rank($a->reason) <=> self::rank($b->reason));

            return ValidationResult::invalid($row->line, $problems);
        }

        \assert($startsAt !== null && $endsAt !== null && $updatedAt !== null);

        return ValidationResult::valid($row->line, new Enrolment(
            email: $email,
            firstName: $this->names->normalise($row->get('first_name')),
            lastName: $this->names->normalise($row->get('last_name')),
            courseCode: mb_strtoupper(Text::clean($row->get('course_code'))),
            role: $role,
            status: $status,
            startsAt: $startsAt,
            endsAt: $endsAt,
            sourceUpdatedAt: $updatedAt,
        ));
    }

    /** @param list<Problem> $problems */
    private function date(RawRow $row, string $column, bool $endOfDay, array &$problems): ?DateTimeImmutable
    {
        try {
            return $this->dates->toUtc($row->get($column), $endOfDay);
        } catch (InvalidDate $e) {
            $problems[] = new Problem(Reason::BadDate, $column, sprintf('%s: %s', $column, $e->getMessage()));

            return null;
        }
    }

    private static function rank(Reason $reason): int
    {
        return match ($reason) {
            Reason::MissingField => 1,
            Reason::InvalidEmail => 2,
            Reason::BadDate => 3,
            Reason::EndsBeforeStart => 4,
            default => 5,
        };
    }
}