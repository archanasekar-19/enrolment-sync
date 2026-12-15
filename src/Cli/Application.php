<?php

declare(strict_types=1);

namespace EnrolmentSync\Cli;

use EnrolmentSync\Config\ConfigException;
use EnrolmentSync\Database\SchemaInstaller;
use PDO;
use EnrolmentSync\Import\Importer;


final class Application
{
    public const EXIT_OK = 0;
    public const EXIT_FAILURE = 1;
    public const EXIT_USAGE = 2;

    private const USAGE = <<<TXT
        Usage:
          php bin/sync create-schema
          php bin/sync import --file <csv> [--dry-run] [--format=json|text]

        TXT;

    /**
     * @param \Closure(): PDO $connect Opens the database only when a command needs it,
     *                                 so "help" works even without a database.
     * @param resource        $stdout
     * @param resource        $stderr
     */
    public function __construct(
        private readonly \Closure $connect,
        private readonly mixed $stdout,
        private readonly mixed $stderr,
    ) {
    }

    /** @param list<string> $argv */
    public function run(array $argv): int
    {
        $command = $argv[1] ?? null;

        try {
            return match ($command) {
                'create-schema'        => $this->createSchema(),
                'import'               => $this->import(array_slice($argv, 2)),
                'help', '--help', '-h' => $this->printUsage(self::EXIT_OK),
                null                   => $this->printUsage(self::EXIT_USAGE),
                default                => $this->unknownCommand($command),
            };
        } catch (UsageError $e) {
            $this->error($e->getMessage());
            fwrite($this->stderr, self::USAGE);

            return self::EXIT_USAGE;
        } catch (ConfigException $e) {
            $this->error('Configuration error: ' . $e->getMessage());
        } catch (\PDOException $e) {
            $this->error('Database error: ' . $e->getMessage());
        } catch (\RuntimeException $e) {
            $this->error('Error: ' . $e->getMessage());
        }

        return self::EXIT_FAILURE;
    }

    private function createSchema(): int
    {
        (new SchemaInstaller())->install(($this->connect)());
        fwrite($this->stdout, "Schema is up to date.\n");

        return self::EXIT_OK;
    }

        /** @param list<string> $args */
    private function import(array $args): int
    {
        $options = ImportOptions::parse($args);
        $importer = new Importer(($this->connect)());

        $outcomes = $options->dryRun
            ? $importer->preview($options->file)
            : $importer->apply($options->file);

        $printer = new OutcomePrinter();
        if ($options->format === 'json') {
            $printer->json($this->stdout, $outcomes);
        } else {
            $printer->text($this->stdout, $outcomes);
            fwrite($this->stdout, $options->dryRun ? "Dry run: nothing was saved.\n" : "Changes saved.\n");
        }

        return self::EXIT_OK;
    } 

    private function printUsage(int $exitCode): int
    {
        fwrite($exitCode === self::EXIT_OK ? $this->stdout : $this->stderr, self::USAGE);

        return $exitCode;
    }

    private function unknownCommand(string $command): int
    {
        $this->error(sprintf('Unknown command "%s".', $command));
        fwrite($this->stderr, self::USAGE);

        return self::EXIT_USAGE;
    }

    private function error(string $message): void
    {
        fwrite($this->stderr, $message . "\n");
    }
}