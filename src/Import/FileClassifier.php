<?php

declare(strict_types=1);

namespace EnrolmentSync\Import;

use EnrolmentSync\Csv\CsvReader;
use EnrolmentSync\Validation\Problem;
use EnrolmentSync\Validation\RowValidator;

/** Decides what happens to every row by looking at the file alone. */
final class FileClassifier
{
    public function __construct(
        private readonly RowValidator $validator = new RowValidator(),
    ) {
    }

    /**
     * The file is opened straight away, so a missing or broken file is reported
     * before any output is written. Rows are classified as the caller iterates.
     *
     * @return \Generator<int, RowOutcome>
     */
    public function classify(string $path): \Generator
    {
        return $this->outcomes(CsvReader::open($path));
    }

    /** @return \Generator<int, RowOutcome> */
    private function outcomes(CsvReader $reader): \Generator
    {
        foreach ($reader->rows() as $row) {
            $result = $this->validator->validate($row);
            $enrolment = $result->enrolment;

            if ($enrolment === null) {
                yield new RowOutcome(
                    $row->line,
                    Action::Skip,
                    $result->reason(),
                    null,
                    array_map(static fn (Problem $problem): string => $problem->message, $result->problems),
                );
                continue;
            }

            yield new RowOutcome($row->line, Action::Create, Reason::Ok, $enrolment);
        }
    }
}