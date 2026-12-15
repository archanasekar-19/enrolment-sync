<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Integration\Import;

use EnrolmentSync\Import\Importer;
use EnrolmentSync\Import\RowOutcome;
use EnrolmentSync\Tests\Integration\DatabaseTestCase;

final class ImporterTest extends DatabaseTestCase
{
    public function testPreviewChangesNothing(): void
    {
        $result = $this->outcomes(fn (Importer $i, string $f) => $i->preview($f), [$this->row('ana@x.nz')]);

        self::assertSame([[1, 'create', 'ok']], $result);
        self::assertSame(0, $this->rowsIn('people'));
        self::assertSame(0, $this->rowsIn('enrolments'));
    }

    
    public function testApplySavesCreatesAndStoresTimesInUtc(): void
    {
        $this->apply([$this->row('ana@x.nz'), $this->row('bad-email')]);

        self::assertSame(1, $this->rowsIn('enrolments'));
        $startsAt = $this->pdo->query("SELECT to_char(starts_at AT TIME ZONE 'UTC', 'YYYY-MM-DD HH24:MI') FROM enrolments")->fetchColumn();
        self::assertSame('2027-01-31 20:00', $startsAt);
    }

    public function testApplyingTheSameFileTwiceChangesNothing(): void
    {
        $rows = [$this->row('ana@x.nz'), $this->row('ben@x.nz', course: 'CS101')];

        $first = $this->apply($rows);
        $updatedAt = $this->pdo->query('SELECT max(updated_at) FROM enrolments')->fetchColumn();
        $second = $this->apply($rows);

        self::assertSame([[1, 'create', 'ok'], [2, 'create', 'ok']], $first);
        self::assertSame([[1, 'unchanged', 'ok'], [2, 'unchanged', 'ok']], $second);
        self::assertSame($updatedAt, $this->pdo->query('SELECT max(updated_at) FROM enrolments')->fetchColumn());
    }

    public function testNewerRowUpdatesAndOlderRowIsStale(): void
    {
        $this->apply([$this->row('ana@x.nz', updatedAt: '2027-01-10T14:00:00')]);

        $newer = $this->apply([$this->row('ana@x.nz', status: 'suspended', updatedAt: '2027-01-11T14:00:00')]);
        $older = $this->apply([$this->row('ana@x.nz', status: 'active', updatedAt: '2027-01-09T14:00:00')]);

        self::assertSame([[1, 'update', 'ok']], $newer);
        self::assertSame([[1, 'skip', 'stale_source']], $older);
        self::assertSame('suspended', $this->pdo->query('SELECT status FROM enrolments')->fetchColumn());
    }

    public function testRoleChangeForASinglePersonIsAnUpdate(): void
    {
        $this->apply([$this->row('ana@x.nz', role: 'student')]);

        self::assertSame([[1, 'update', 'ok']], $this->apply([$this->row('ana@x.nz', role: 'teacher', updatedAt: '2027-01-11T14:00:00')]));
        self::assertSame('teacher', $this->pdo->query('SELECT role FROM enrolments')->fetchColumn());
    }

    public function testSkippedAndConflictingRowsAreNotSaved(): void
    {
        $this->apply([
            $this->row('ana@x.nz', role: 'student'),
            $this->row('ana@x.nz', role: 'teacher'),
            $this->row('ben@x.nz'),
            $this->row('ben@x.nz'),
        ]);

        self::assertSame(1, $this->rowsIn('enrolments'));
    }

    public function testStoppingHalfwayRollsEverythingBack(): void
    {
        $outcomes = (new Importer($this->pdo))->apply($this->csv([$this->row('ana@x.nz'), $this->row('ben@x.nz')]));
        $outcomes->current(); // first row handled, then the caller gives up
        unset($outcomes);

        self::assertSame(0, $this->rowsIn('enrolments'));
    }

    /**
     * @param list<string> $rows
     *
     * @return list<array{int, string, string}>
     */
    private function apply(array $rows): array
    {
        return $this->outcomes(fn (Importer $i, string $f) => $i->apply($f), $rows);
    }

    /**
     * @param \Closure(Importer, string): iterable<RowOutcome> $action
     * @param list<string>                                    $rows
     *
     * @return list<array{int, string, string}>
     */
    private function outcomes(\Closure $action, array $rows): array
    {
        $outcomes = $action(new Importer($this->pdo), $this->csv($rows));

        return array_values(array_map(
            static fn (RowOutcome $o): array => [$o->line, $o->action->value, $o->reason->value],
            iterator_to_array($outcomes, false),
        ));
    }
}