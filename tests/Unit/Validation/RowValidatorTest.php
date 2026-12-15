<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Validation;

use EnrolmentSync\Csv\CsvReader;
use EnrolmentSync\Csv\RawRow;
use EnrolmentSync\Import\Reason;
use EnrolmentSync\Validation\RowValidator;
use EnrolmentSync\Validation\ValidationResult;
use PHPUnit\Framework\TestCase;

final class RowValidatorTest extends TestCase
{
    public function testValidRowIsNormalised(): void
    {
        $result = $this->validate([
            'email' => ' Ana@X.NZ ', 'first_name' => 'ANA', 'course_code' => ' math101 ',
            'role' => ' Student ', 'status' => 'ACTIVE',
        ]);

        self::assertTrue($result->isValid());
        self::assertSame(Reason::Ok, $result->reason());
        $enrolment = $result->enrolment;
        self::assertNotNull($enrolment);
        self::assertSame('ana@x.nz', $enrolment->email);
        self::assertSame('Ana', $enrolment->firstName);
        self::assertSame('MATH101', $enrolment->courseCode);
        self::assertSame('student', $enrolment->role);
        self::assertSame('active', $enrolment->status);
        self::assertSame('2027-01-31T20:00:00+00:00', $enrolment->startsAt->format('c'));
    }

    public function testEmptyRequiredValueIsMissingField(): void
    {
        $result = $this->validate(['last_name' => '   ']);

        self::assertSame(Reason::MissingField, $result->reason());
        self::assertSame('last_name', $result->problems[0]->field);
    }

    public function testInvalidEmail(): void
    {
        self::assertSame(Reason::InvalidEmail, $this->validate(['email' => 'john@example.com@example.com'])->reason());
    }

    public function testBadDate(): void
    {
        $result = $this->validate(['source_updated_at' => '2027-02-30T09:00:00']);

        self::assertSame(Reason::BadDate, $result->reason());
        self::assertSame('source_updated_at', $result->problems[0]->field);
    }

    public function testEveryProblemIsReportedAndTheFirstDecidesTheReason(): void
    {
        $result = $this->validate(['email' => 'bad', 'starts_at' => 'soon', 'last_name' => '']);

        self::assertSame(Reason::MissingField, $result->reason());
        self::assertSame(
            ['last_name', 'email', 'starts_at'],
            array_map(static fn ($problem) => $problem->field, $result->problems),
        );
    }

        public function testEndsBeforeStart(): void
    {
        self::assertSame(Reason::EndsBeforeStart, $this->validate(['ends_at' => '2027-01-01T09:00:00'])->reason());
    }

    public function testEqualStartAndEndIsAllowed(): void
    {
        self::assertTrue($this->validate(['ends_at' => '2027-02-01T09:00:00'])->isValid());
    }

    /** @param array<string, string> $overrides */
    private function validate(array $overrides): ValidationResult
    {
        return (new RowValidator())->validate(new RawRow(1, $this->values($overrides)));
    }

    /**
     * @param array<string, string> $overrides
     *
     * @return array<string, string>
     */
    private function values(array $overrides): array
    {
        $valid = [
            'email' => 'ana@x.nz', 'first_name' => 'Ana', 'last_name' => 'Lee', 'course_code' => 'MATH101',
            'role' => 'student', 'starts_at' => '2027-02-01T09:00:00', 'ends_at' => '2027-06-30T17:00:00',
            'status' => 'active', 'source_updated_at' => '2027-01-10T14:00:00',
        ];
        self::assertSame(CsvReader::COLUMNS, array_keys($valid));

        return array_merge($valid, $overrides);
    }

        public function testUnknownRoleOrStatusIsReportedAsMissingField(): void
    {
        $role = $this->validate(['role' => 'tutor']);
        $status = $this->validate(['status' => 'inactive']);

        self::assertSame(Reason::MissingField, $role->reason());
        self::assertStringContainsString('role "tutor" is not one of', $role->problems[0]->message);
        self::assertSame(Reason::MissingField, $status->reason());
    }


        public function testRowWithShiftedValuesIsRejected(): void
    {
        $row = new RawRow(3, $this->values([]), 'Row has 10 fields but the header has 9');

        $result = (new RowValidator())->validate($row);

        self::assertSame(Reason::MissingField, $result->reason());
        self::assertStringContainsString('Row has 10 fields', $result->problems[0]->message);
    }
}