<?php

declare(strict_types=1);

namespace EnrolmentSync\Csv;

/**
 * Streams a CSV export one row at a time, so memory use stays flat
 * no matter how many rows the file has.
 */

final class CsvReader
{
    public const COLUMNS = [
        'email', 'first_name', 'last_name', 'course_code', 'role',
        'starts_at', 'ends_at', 'status', 'source_updated_at',
    ];

    /**
     * @param resource           $handle
     * @param array<string, int> $columnIndex column name => position in the row
     */
    private function __construct(
        private mixed $handle,
        private readonly string $delimiter,
        private readonly array $columnIndex,
        private readonly int $headerWidth,
    ) {
    }

    public static function open(string $path): self
    {
        if (!is_file($path)) {
            throw new CsvException(sprintf('File not found: %s', $path));
        }
        $handle = @fopen($path, 'rb');
        if ($handle === false) {
            throw new CsvException(sprintf('File is not readable: %s', $path));
        }

        $headerLine = fgets($handle);
        if ($headerLine === false || trim($headerLine) === '') {
            fclose($handle);
            throw new CsvException('File is empty: expected a header row');
        }

        $delimiter = self::detectDelimiter($headerLine);
        $header = str_getcsv(rtrim($headerLine, "\r\n"), $delimiter, '"', '');

        $columnIndex = [];
        foreach ($header as $position => $name) {
            $key = self::normaliseHeader((string) $name);
            if ($key !== '' && !array_key_exists($key, $columnIndex)) {
                $columnIndex[$key] = $position;
            }
        }

        $missing = array_values(array_diff(self::COLUMNS, array_keys($columnIndex)));
        if ($missing !== []) {
            fclose($handle);
            throw new CsvException('Missing required columns: ' . implode(', ', $missing));
        }

        return new self($handle,$delimiter, $columnIndex, count($header));
    }

        /**
     * Yields rows lazily. Can be iterated once; open the file again to re-read it.
     *
     * @return \Generator<int, RawRow>
     */
    public function rows(): \Generator
    {
        $line = 0;
        while (($fields = fgetcsv($this->handle, null, $this->delimiter, '"', '')) !== false) {
            if ($fields === [null]) {
                continue; // blank line: not a record, so not counted
            }
            $line++;
            yield $this->toRow($line, $fields);
        }
    }

    public function __destruct()
    {
        if (is_resource($this->handle)) {
            fclose($this->handle);
        }
    }

    /** @param list<string|null> $fields */
    private function toRow(int $line, array $fields): RawRow
    {
        $values = [];
        foreach (self::COLUMNS as $column) {
            $values[$column] = self::cleanValue((string) ($fields[$this->columnIndex[$column]] ?? ''));
        }

        return new RawRow($line, $values, $this->structuralProblem($fields));
    }

        /** @param list<string|null> $fields */
    private function structuralProblem(array $fields): ?string
    {
        $extra = array_slice($fields, $this->headerWidth);
        $nonEmpty = array_filter($extra, static fn ($value): bool => trim((string) $value) !== '');
        if ($nonEmpty === []) {
            return null; // trailing empty fields from a trailing delimiter are harmless
        }

        return sprintf(
            'Row has %d fields but the header has %d; a value may contain an unquoted delimiter',
            count($fields),
            $this->headerWidth,
        );
    }

        private static function cleanValue(string $value): string
    {
        if (mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }

        // Some exporting systems write Windows-1252, e.g. "é" as the single byte 0xE9.
        return mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
    }

        private static function detectDelimiter(string $headerLine): string
    {
        $best = ',';
        $bestMatches = 0;

        foreach ([',', ';', "\t", '|'] as $candidate) {
            $names = array_map(
                static fn ($name): string => self::normaliseHeader((string) $name),
                str_getcsv(rtrim($headerLine, "\r\n"), $candidate, '"', ''),
            );
            $matches = count(array_intersect(self::COLUMNS, $names));
            if ($matches > $bestMatches) {
                $best = $candidate;
                $bestMatches = $matches;
            }
        }

        return $best;
    }

        private static function normaliseHeader(string $name): string
    {
        $name = preg_replace('/^\xEF\xBB\xBF/', '', $name) ?? $name; // UTF-8 BOM, e.g. from Excel
        $name = strtolower(trim($name));

        return preg_replace('/[\s\-]+/', '_', $name) ?? $name;     // "First Name" / "first-name" -> first_name
    }
}