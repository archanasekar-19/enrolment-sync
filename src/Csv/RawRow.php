<?php

declare(strict_types=1);

namespace EnrolmentSync\Csv;

/** One data row exactly as it came out of the file, before any validation. */
final readonly class RawRow
{
        /**
     * @param int                   $line              1-based data row number (header excluded)
     * @param array<string, string> $values            the nine known columns, keyed by name
     * @param string|null           $structuralProblem set when the row's shape is wrong
     */
    public function __construct(
        public int $line,
        public array $values,
        public ?string $structuralProblem = null,
    ) {
    }

    public function get(string $column): string
    {
        return $this->values[$column] ?? '';
    }
}