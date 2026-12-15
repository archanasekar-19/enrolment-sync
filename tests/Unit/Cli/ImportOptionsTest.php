<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Cli;

use EnrolmentSync\Cli\ImportOptions;
use EnrolmentSync\Cli\UsageError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ImportOptionsTest extends TestCase
{
    public function testDefaults(): void
    {
        $options = ImportOptions::parse(['--file', 'a.csv']);

        self::assertSame('a.csv', $options->file);
        self::assertFalse($options->dryRun);
        self::assertSame('text', $options->format);
    }

    public function testAcceptsBothSpellingsOfValues(): void
    {
        $options = ImportOptions::parse(['--file=a.csv', '--dry-run', '--format', 'json']);

        self::assertSame('a.csv', $options->file);
        self::assertTrue($options->dryRun);
        self::assertSame('json', $options->format);
    }

    /** @return iterable<string, array{list<string>, string}> */
    public static function badArguments(): iterable
    {
        yield 'no file' => [['--dry-run'], '--file is required'];
        yield 'file without value' => [['--file'], '--file needs a value'];
        yield 'file followed by option' => [['--file', '--dry-run'], '--file needs a value'];
        yield 'unknown format' => [['--file', 'a.csv', '--format=xml'], '--format must be json or text'];
        yield 'unknown option' => [['--file', 'a.csv', '--verbose'], 'Unknown option "--verbose"'];
        yield 'dry-run with value' => [['--file', 'a.csv', '--dry-run=yes'], '--dry-run does not take a value'];
    }

    /** @param list<string> $args */
    #[DataProvider('badArguments')]
    public function testRejects(array $args, string $message): void
    {
        $this->expectException(UsageError::class);
        $this->expectExceptionMessage($message);

        ImportOptions::parse($args);
    }
}