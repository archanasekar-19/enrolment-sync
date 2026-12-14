<?php

declare(strict_types=1);

namespace EnrolmentSync\Csv;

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
        private readonly array $columnIndex,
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

        $header = str_getcsv(rtrim($headerLine, "\r\n"), ',', '"', '');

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

        return new self($handle, $columnIndex);
    }

    public function __destruct()
    {
        if (is_resource($this->handle)) {
            fclose($this->handle);
        }
    }

    private static function normaliseHeader(string $name): string
    {
        return strtolower(trim($name));
    }
}