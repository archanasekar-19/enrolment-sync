<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Cli;

use EnrolmentSync\Cli\Application;
use PHPUnit\Framework\TestCase;

final class ApplicationTest extends TestCase
{
    public function testUnknownCommandIsAUsageErrorAndNeverTouchesTheDatabase(): void
    {
        [$app, $out, $err] = $this->app();

        $exit = $app->run(['sync', 'frobnicate']);

        self::assertSame(Application::EXIT_USAGE, $exit);
        self::assertStringContainsString('Unknown command "frobnicate"', $this->read($err));
        self::assertSame('', $this->read($out));
    }

    public function testNoCommandPrintsUsageAsAnError(): void
    {
        [$app, , $err] = $this->app();

        self::assertSame(Application::EXIT_USAGE, $app->run(['sync']));
        self::assertStringContainsString('Usage:', $this->read($err));
    }

    //     public function testDryRunPrintsExactlyTheJsonShapeFromTheBrief(): void
    // {
    //     $csv = (string) tempnam(sys_get_temp_dir(), 'csv');
    //     file_put_contents($csv, implode("\n", [
    //         'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at',
    //         'ana@x.nz,Ana,Lee,MATH101,student,2027-02-01T09:00:00,2027-06-30T17:00:00,active,2027-01-10T14:00:00',
    //         'bad,Ben,Ng,MATH101,student,2027-02-01T09:00:00,2027-06-30T17:00:00,active,2027-01-10T14:00:00',
    //     ]) . "\n");
    //     [$app, $out] = $this->app();

    //     $exit = $app->run(['sync', 'import', '--file', $csv, '--dry-run', '--format=json']);
    //     unlink($csv);

    //     self::assertSame(Application::EXIT_OK, $exit);
    //     self::assertSame(
    //         '{"rows":[{"line":1,"action":"create","reason":"ok"},{"line":2,"action":"skip","reason":"invalid_email"}]}' . "\n",
    //         $this->read($out),
    //     );
    // }

    // public function testMissingFileFailsWithoutWritingToStdout(): void
    // {
    //     [$app, $out, $err] = $this->app();

    //     $exit = $app->run(['sync', 'import', '--file', '/no/such.csv', '--dry-run', '--format=json']);

    //     self::assertSame(Application::EXIT_FAILURE, $exit);
    //     self::assertSame('', $this->read($out));
    //     self::assertStringContainsString('File not found', $this->read($err));
    // }

    public function testBadImportArgumentsAreAUsageError(): void
    {
        [$app, , $err] = $this->app();

        self::assertSame(Application::EXIT_USAGE, $app->run(['sync', 'import', '--dry-run']));
        self::assertStringContainsString('--file is required', $this->read($err));
    }

    /** @return array{Application, resource, resource} */
    private function app(): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        $connect = static fn (): never => self::fail('Database must not be opened for this command');

        return [new Application(\Closure::fromCallable($connect), $out, $err), $out, $err];
    }

    /** @param resource $stream */
    private function read($stream): string
    {
        rewind($stream);

        return (string) stream_get_contents($stream);
    }
}