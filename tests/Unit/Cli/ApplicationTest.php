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