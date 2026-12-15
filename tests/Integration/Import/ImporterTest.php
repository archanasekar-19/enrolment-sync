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