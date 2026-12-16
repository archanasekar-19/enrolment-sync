<?php

declare(strict_types=1);

namespace EnrolmentSync\Import;

use EnrolmentSync\Csv\CsvReader;

/**
 * Writes the rows that will not be imported (skip or conflict) as a CSV a person
 * can fix and re-upload: why it was rejected, followed by the row's original values.
 */
final class RejectsCsvWriter
{
    /**
     * Outcomes and the file's rows come out in the same order with the same line
     * numbers, so the file is read again alongside them instead of keeping rows in memory.
     *
     * @param resource             $out
     * @param iterable<RowOutcome> $outcomes
     */
    public function write($out, string $path, iterable $outcomes): void
    {
        fputcsv($out, ['line', 'action', 'reason', 'details', ...CsvReader::COLUMNS], ',', '"', '');

        $rows = CsvReader::open($path)->rows();
        foreach ($outcomes as $outcome) {
            while ($rows->valid() && $rows->current()->line < $outcome->line) {
                $rows->next();
            }
            if ($outcome->action !== Action::Skip && $outcome->action !== Action::Conflict) {
                continue;
            }

            $values = $rows->valid() ? $rows->current()->values : [];
            fputcsv($out, [
                $outcome->line,
                $outcome->action->value,
                $outcome->reason->value,
                self::safeCell(implode('; ', $outcome->messages)),
                ...array_map(static fn (string $column): string => self::safeCell($values[$column] ?? ''), CsvReader::COLUMNS),
            ], ',', '"', '');
        }
    }

    /**
     * Spreadsheet apps run a cell that starts with = + - @ (or a tab or carriage return)
     * as a formula. These values come from an untrusted file and rejects.csv is meant to
     * be opened in a spreadsheet, so such cells get a leading apostrophe and show as text.
     */
    private static function safeCell(string $value): string
    {
        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'" . $value : $value;
    }
}
