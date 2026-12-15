<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Import;

use EnrolmentSync\Import\FileClassifier;
use EnrolmentSync\Import\RowOutcome;
use PHPUnit\Framework\TestCase;

final class FileClassifierTest extends TestCase
{
    private const HEADER = 'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at';

    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
    }

    public function testValidRowsAreCreatedAndInvalidRowsSkipped(): void
    {
        $result = $this->classify([
            $this->row('ana@x.nz'),
            $this->row('not-an-email'),
        ]);

        self::assertSame([[1, 'create', 'ok'], [2, 'skip', 'invalid_email']], $result);
    }

    public function testClassifiesTheSampleExport(): void
    {
        $outcomes = iterator_to_array((new FileClassifier())->classify(__DIR__ . '/../../../sample/enrolments_sample.csv'), false);
        $notCreated = array_values(array_filter($outcomes, static fn (RowOutcome $o): bool => $o->action->value !== 'create'));

        self::assertCount(36, $outcomes);
        self::assertSame(
            [[5, 'skip', 'invalid_email'], [10, 'skip', 'missing_field']],
            array_map(static fn (RowOutcome $o): array => [$o->line, $o->action->value, $o->reason->value], array_slice($notCreated, 0, 2)),
        );
    }

    /**
     * @param list<string> $rows
     *
     * @return list<array{int, string, string}>
     */
    private function classify(array $rows): array
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, self::HEADER . "\n" . implode("\n", $rows) . "\n");
        $this->tempFiles[] = $path;

        return array_map(
            static fn (RowOutcome $o): array => [$o->line, $o->action->value, $o->reason->value],
            iterator_to_array((new FileClassifier())->classify($path), false),
        );
    }

    private function row(
        string $email,
        string $course = 'MATH101',
        string $role = 'student',
        string $updatedAt = '2027-01-10T14:00:00',
    ): string {
        return sprintf('%s,Ana,Lee,%s,%s,2027-02-01T09:00:00,2027-06-30T17:00:00,active,%s', $email, $course, $role, $updatedAt);
    }

        public function testEveryRowOfARoleConflictIsMarked(): void
    {
        $result = $this->classify([
            $this->row('ana@x.nz', role: 'student'),
            $this->row('ben@x.nz'),
            $this->row('ANA@X.NZ', role: 'teacher'),
        ]);

        self::assertSame([
            [1, 'conflict', 'role_conflict_in_file'],
            [2, 'create', 'ok'],
            [3, 'conflict', 'role_conflict_in_file'],
        ], $result);
    }

    public function testSameRoleInDifferentCoursesIsNotAConflict(): void
    {
        $result = $this->classify([
            $this->row('ana@x.nz', course: 'MATH101', role: 'student'),
            $this->row('ana@x.nz', course: 'CS101', role: 'teacher'),
        ]);

        self::assertSame([[1, 'create', 'ok'], [2, 'create', 'ok']], $result);
    }

    public function testInvalidRowsTakeNoPartInConflicts(): void
    {
        $invalidTeacherRow = str_replace('2027-06-30T17:00:00', 'never', $this->row('ana@x.nz', role: 'teacher'));
        $result = $this->classify([$this->row('ana@x.nz'), $invalidTeacherRow]);

        self::assertSame([[1, 'create', 'ok'], [2, 'skip', 'bad_date']], $result);
    }

        public function testLaterRowWithSameKeyIsADuplicateAndTheFirstWins(): void
    {
        $result = $this->classify([
            $this->row('ana@x.nz', updatedAt: '2027-01-10T14:00:00'),
            $this->row(' Ana@X.NZ', updatedAt: '2027-01-10T14:00:00'),
            $this->row('ana@x.nz', updatedAt: '2027-01-12T14:00:00'),
        ]);

        self::assertSame([
            [1, 'create', 'ok'],
            [2, 'skip', 'duplicate_in_file'],
            [3, 'skip', 'duplicate_in_file'],
        ], $result);
    }

    public function testLaterRowThatIsOlderIsStale(): void
    {
        $result = $this->classify([
            $this->row('ana@x.nz', updatedAt: '2027-01-10T14:00:00'),
            $this->row('ana@x.nz', updatedAt: '2027-01-09T14:00:00'),
        ]);

        self::assertSame([[1, 'create', 'ok'], [2, 'skip', 'stale_source']], $result);
    }
}