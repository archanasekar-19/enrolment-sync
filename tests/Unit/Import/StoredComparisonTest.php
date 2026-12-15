<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Import;

use DateTimeImmutable;
use EnrolmentSync\Import\Action;
use EnrolmentSync\Import\Enrolment;
use EnrolmentSync\Import\Reason;
use EnrolmentSync\Import\RowOutcome;
use EnrolmentSync\Import\StoredComparison;
use EnrolmentSync\Import\StoredRecord;
use PHPUnit\Framework\TestCase;

final class StoredComparisonTest extends TestCase
{
    private const UPDATED = '2027-01-10T01:00:00+00:00';

    public function testNothingStoredMeansCreate(): void
    {
        self::assertSame(['create', 'ok'], $this->decide($this->enrolment(), null));
    }

    public function testPersonStoredButNotInThisCourseMeansCreate(): void
    {
        $personOnly = new StoredRecord('Ana', 'Lee', $this->ts(self::UPDATED));

        self::assertSame(['create', 'ok'], $this->decide($this->enrolment(), $personOnly));
    }

    public function testIdenticalMeansUnchanged(): void
    {
        self::assertSame(['unchanged', 'ok'], $this->decide($this->enrolment(), $this->stored()));
    }

    public function testDifferentValueMeansUpdateAndListsTheChange(): void
    {
        $outcome = (new StoredComparison())->decide($this->row($this->enrolment(status: 'suspended')), $this->stored());

        self::assertSame(Action::Update, $outcome->action);
        self::assertSame(['changes: status'], $outcome->messages);
    }

    public function testOlderThanStoredIsStale(): void
    {
        $older = $this->enrolment(status: 'suspended', updatedAt: '2027-01-09T01:00:00+00:00');

        self::assertSame(['skip', 'stale_source'], $this->decide($older, $this->stored()));
    }

    public function testSameTimestampWithDifferentValuesIsAnUpdate(): void
    {
        self::assertSame(['update', 'ok'], $this->decide($this->enrolment(role: 'teacher'), $this->stored()));
    }

    public function testNameChangeCountsOnlyWhenTheRowIsNewerThanTheStoredName(): void
    {
        $sameAge = $this->enrolment(firstName: 'Anna');
        $newer = $this->enrolment(firstName: 'Anna', updatedAt: '2027-01-11T01:00:00+00:00');

        self::assertSame(['unchanged', 'ok'], $this->decide($sameAge, $this->stored()));
        $outcome = (new StoredComparison())->decide($this->row($newer), $this->stored());
        self::assertSame(['changes: source_updated_at, first_name'], $outcome->messages);
    }

    public function testRowsAlreadySkippedByTheFileAreLeftAlone(): void
    {
        $skipped = new RowOutcome(4, Action::Skip, Reason::DuplicateInFile, $this->enrolment());

        self::assertSame($skipped, (new StoredComparison())->decide($skipped, $this->stored()));
    }

    /** @return array{string, string} */
    private function decide(Enrolment $enrolment, ?StoredRecord $stored): array
    {
        $outcome = (new StoredComparison())->decide($this->row($enrolment), $stored);

        return [$outcome->action->value, $outcome->reason->value];
    }

    private function row(Enrolment $enrolment): RowOutcome
    {
        return new RowOutcome(1, Action::Create, Reason::Ok, $enrolment);
    }

    private function stored(): StoredRecord
    {
        return new StoredRecord(
            firstName: 'Ana',
            lastName: 'Lee',
            personUpdatedAt: $this->ts(self::UPDATED),
            role: 'student',
            status: 'active',
            startsAt: $this->ts('2027-01-31T20:00:00+00:00'),
            endsAt: $this->ts('2027-06-30T05:00:00+00:00'),
            updatedAt: $this->ts(self::UPDATED),
        );
    }

    private function enrolment(
        string $role = 'student',
        string $status = 'active',
        string $firstName = 'Ana',
        string $updatedAt = self::UPDATED,
    ): Enrolment {
        return new Enrolment(
            email: 'ana@x.nz',
            firstName: $firstName,
            lastName: 'Lee',
            courseCode: 'MATH101',
            role: $role,
            status: $status,
            startsAt: new DateTimeImmutable('2027-01-31T20:00:00+00:00'),
            endsAt: new DateTimeImmutable('2027-06-30T05:00:00+00:00'),
            sourceUpdatedAt: new DateTimeImmutable($updatedAt),
        );
    }

    private function ts(string $iso): int
    {
        return (new DateTimeImmutable($iso))->getTimestamp();
    }
}