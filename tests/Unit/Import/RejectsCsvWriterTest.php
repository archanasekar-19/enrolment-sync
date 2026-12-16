<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Import;

use EnrolmentSync\Import\Action;
use EnrolmentSync\Import\Reason;
use EnrolmentSync\Import\RejectsCsvWriter;
use EnrolmentSync\Import\RowOutcome;
use PHPUnit\Framework\TestCase;

final class RejectsCsvWriterTest extends TestCase
{
    private const HEADER = 'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at';

    public function testValuesThatASpreadsheetWouldRunAsFormulasAreWrittenAsText(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($file, self::HEADER . "\n" . 'bad,=1+2,@SUM(A1),-CS1,student,2027-02-01,2027-06-30,active,2027-01-10' . "\n");

        $out = fopen('php://memory', 'w+');
        (new RejectsCsvWriter())->write($out, $file, [
            new RowOutcome(1, Action::Skip, Reason::InvalidEmail, null, ['"bad" is not a valid email address']),
        ]);
        unlink($file);
        rewind($out);
        $lines = explode("\n", trim((string) stream_get_contents($out)));

        self::assertSame(
            ['1', 'skip', 'invalid_email', '"bad" is not a valid email address', 'bad', "'=1+2", "'@SUM(A1)", "'-CS1", 'student', '2027-02-01', '2027-06-30', 'active', '2027-01-10'],
            str_getcsv($lines[1], ',', '"', ''),
        );
    }
}
