<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Csv;

use EnrolmentSync\Csv\CsvException;
use EnrolmentSync\Csv\CsvReader;
use PHPUnit\Framework\TestCase;

final class CsvReaderTest extends TestCase
{
    private const HEADER = 'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at';
    private const ROW = 'a@x.nz,Ana,Lee,MATH101,student,2027-02-01T09:00:00,2027-06-30T17:00:00,active,2027-01-10T14:00:00';

    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
    }

    public function testOpensAFileWithAllRequiredColumns(): void
    {
        self::assertInstanceOf(CsvReader::class, CsvReader::open($this->csv(self::HEADER . "\n")));
    }

    public function testMissingFileIsReported(): void
    {
        $this->expectException(CsvException::class);
        $this->expectExceptionMessage('File not found');

        CsvReader::open('/no/such/file.csv');
    }

    public function testEmptyFileIsReported(): void
    {
        $this->expectException(CsvException::class);
        $this->expectExceptionMessage('File is empty');

        CsvReader::open($this->csv(''));
    }

    public function testMissingRequiredColumnsAreListed(): void
    {
        $this->expectException(CsvException::class);
        $this->expectExceptionMessage('Missing required columns: course_code, role');

        CsvReader::open($this->csv("email,first_name,last_name,starts_at,ends_at,status,source_updated_at\n"));
    }

    private function csv(string $content): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $content);
        $this->tempFiles[] = $path;

        return $path;
    }

        public function testReadsTheSampleExportWithWindowsLineEndings(): void
    {
        $rows = $this->readAll(__DIR__ . '/../../../sample/enrolments_sample.csv');

        self::assertCount(36, $rows);
        self::assertSame(1, $rows[0]->line);
        self::assertSame(36, $rows[35]->line);
        self::assertSame('user1@example.com', $rows[0]->get('email'));
        self::assertSame('2026-02-11T08:00:00', $rows[0]->get('source_updated_at'));
        self::assertArrayNotHasKey('notes', $rows[0]->values);
    }

    public function testQuotedValuesMayContainCommasAndNewlines(): void
    {
        $quoted = str_replace('Lee', '"Lee, Jr"', self::ROW) . ",\"line one\nline two\"";
        $rows = $this->readAll($this->csv(self::HEADER . ",notes\n" . $quoted . "\n" . self::ROW . ",\n"));

        self::assertCount(2, $rows);
        self::assertSame('Lee, Jr', $rows[0]->get('last_name'));
        self::assertSame(2, $rows[1]->line);
    }

    /** @return list<RawRow> */
    private function readAll(string $path): array
    {
        return iterator_to_array(CsvReader::open($path)->rows(), false);
    }


        public function testBlankLinesAreSkippedAndNotCounted(): void
    {
        $rows = $this->readAll($this->csv(self::HEADER . "\n\n" . self::ROW . "\n\r\n" . self::ROW . "\n\n"));

        self::assertCount(2, $rows);
        self::assertSame(2, $rows[1]->line);
    }

        public function testAcceptsBomAndHeaderNameVariations(): void
    {
        $header = "\xEF\xBB\xBFEmail,First Name,last-name,Course_Code,ROLE,starts_at,ends_at,status,source_updated_at";
        $rows = $this->readAll($this->csv($header . "\r\n" . self::ROW . "\r\n"));

        self::assertSame('a@x.nz', $rows[0]->get('email'));
        self::assertSame('Ana', $rows[0]->get('first_name'));
    }

        public function testDetectsSemicolonSeparatedExports(): void
    {
        $content = str_replace(',', ';', self::HEADER . "\n" . self::ROW . "\n");
        $rows = $this->readAll($this->csv($content));

        self::assertSame('MATH101', $rows[0]->get('course_code'));
    }

        public function testFlagsRowsWithMoreValuesThanTheHeader(): void
    {
        $rows = $this->readAll($this->csv(self::HEADER . "\n" . self::ROW . ",extra\n" . self::ROW . ",,\n"));

        self::assertStringContainsString('Row has 10 fields but the header has 9', (string) $rows[0]->structuralProblem);
        self::assertNull($rows[1]->structuralProblem);
    }

        public function testConvertsWindows1252ValuesToUtf8(): void
    {
        $rows = $this->readAll($this->csv(self::HEADER . "\n" . str_replace('Ana', "Jos\xE9", self::ROW) . "\n"));

        self::assertSame('José', $rows[0]->get('first_name'));
    }
}