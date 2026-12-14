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
}