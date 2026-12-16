<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Integration\Cli;

use EnrolmentSync\Tests\Integration\DatabaseTestCase;

/** Runs the real bin/sync, the way reviewers and scripts will. */
final class ImportCommandTest extends DatabaseTestCase
{
    public function testDryRunPrintsExactlyTheJsonShapeFromTheBrief(): void
    {
        $file = $this->csv([$this->row('ana@x.nz'), $this->row('bad')]);

        [$exit, $stdout] = $this->sync(['import', '--file', $file, '--dry-run', '--format=json']);

        self::assertSame(0, $exit);
        self::assertSame(
            '{"rows":[{"line":1,"action":"create","reason":"ok"},{"line":2,"action":"skip","reason":"invalid_email"}]}' . "\n",
            $stdout,
        );
        self::assertSame(0, $this->rowsIn('enrolments'));
    }

    public function testMissingFileFailsWithoutWritingToStdout(): void
    {
        [$exit, $stdout, $stderr] = $this->sync(['import', '--file', '/no/such.csv', '--dry-run', '--format=json']);

        self::assertSame(1, $exit);
        self::assertSame('', $stdout);
        self::assertStringContainsString('File not found', $stderr);
    }

    
    public function testTwoImportsAtTheSameTimeDoNotCorruptData(): void
    {
        $rows = [];
        for ($i = 1; $i <= 2000; $i++) {
            $rows[] = $this->row("user{$i}@x.nz", course: 'C' . ($i % 20));
        }
        $file = $this->csv($rows);

        $first = $this->start(['import', '--file', $file, '--format=json']);
        $second = $this->start(['import', '--file', $file, '--format=json']);
        $results = [$this->finish($first), $this->finish($second)];

        self::assertSame([0, 0], array_column($results, 0));
                $summaries = array_map(static function (array $result): string {
            $decoded = json_decode($result[1], true);
            self::assertIsArray($decoded, sprintf(
                "Output was not valid JSON.\n--- stdout (start) ---\n%s\n--- stderr ---\n%s",
                substr($result[1], 0, 800),
                $result[2],
            ));
            $counts = array_count_values(array_column($decoded['rows'], 'action'));
            ksort($counts);

            return http_build_query($counts);
        }, $results);
        sort($summaries);
        // Whichever ran first created everything; the other waited for the lock and found nothing to do.
        self::assertSame(['create=2000', 'unchanged=2000'], $summaries);
        self::assertSame(2000, $this->rowsIn('enrolments'));
    }

    /**
     * @param list<string> $args
     *
     * @return array{int, string, string}
     */
    private function sync(array $args): array
    {
        return $this->finish($this->start($args));
    }

    /**
     * Output goes to temporary files, not pipes: a pipe holds only ~64 KB, and a
     * process blocked on a full pipe while holding the import lock would deadlock the test.
     *
     * @param list<string> $args
     *
     * @return array{resource, string, string}
     */
    private function start(array $args): array
    {
        $stdout = (string) tempnam(sys_get_temp_dir(), 'out');
        $stderr = (string) tempnam(sys_get_temp_dir(), 'err');
        $command = array_merge([PHP_BINARY, __DIR__ . '/../../../bin/sync'], $args);
        $process = proc_open($command, [1 => ['file', $stdout, 'w'], 2 => ['file', $stderr, 'w']], $pipes, null, self::testEnvironment());
        self::assertIsResource($process);

        return [$process, $stdout, $stderr];
    }

    /**
     * @param array{resource, string, string} $started
     *
     * @return array{int, string, string}
     */
    private function finish(array $started): array
    {
        [$process, $stdoutFile, $stderrFile] = $started;
        $exit = proc_close($process);
        $output = [$exit, (string) file_get_contents($stdoutFile), (string) file_get_contents($stderrFile)];
        unlink($stdoutFile);
        unlink($stderrFile);

        return $output;
    }
}