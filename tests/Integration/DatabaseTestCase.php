<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Integration;

use EnrolmentSync\Config\DbConfig;
use EnrolmentSync\Database\ConnectionFactory;
use EnrolmentSync\Database\SchemaInstaller;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Tests that need a real PostgreSQL. They use a separate "<DB_NAME>_test" database,
 * created on first use, so running the tests never touches your development data.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected const HEADER = 'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at';

    protected PDO $pdo;

    /** @var list<string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        $this->pdo = ConnectionFactory::create(self::testConfig());
        (new SchemaInstaller())->install($this->pdo);
        $this->pdo->exec('TRUNCATE people, enrolments RESTART IDENTITY CASCADE');
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
    }

    /** Environment for child processes (e.g. bin/sync) so they use the test database too. */
    protected static function testEnvironment(): array
    {
        return array_merge(getenv(), ['DB_NAME' => self::testConfig()->name]);
    }

    /** @param list<string> $rows */
    protected function csv(array $rows): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, self::HEADER . "\n" . implode("\n", $rows) . "\n");
        $this->tempFiles[] = $path;

        return $path;
    }

    protected function row(
        string $email,
        string $course = 'MATH101',
        string $role = 'student',
        string $status = 'active',
        string $updatedAt = '2027-01-10T14:00:00',
        string $firstName = 'Ana',
    ): string {
        return sprintf(
            '%s,%s,Lee,%s,%s,2027-02-01T09:00:00,2027-06-30T17:00:00,%s,%s',
            $email,
            $firstName,
            $course,
            $role,
            $status,
            $updatedAt,
        );
    }

    protected function rowsIn(string $table): int
    {
        return (int) $this->pdo->query("SELECT count(*) FROM {$table}")->fetchColumn();
    }

    private static function testConfig(): DbConfig
    {
        $base = DbConfig::fromEnvironment(getenv());
        $test = new DbConfig($base->host, $base->port, $base->name . '_test', $base->user, $base->password);

        $admin = ConnectionFactory::create(new DbConfig($base->host, $base->port, 'postgres', $base->user, $base->password));
        $exists = $admin->prepare('SELECT 1 FROM pg_database WHERE datname = ?');
        $exists->execute([$test->name]);
        if ($exists->fetchColumn() === false) {
            $admin->exec(sprintf('CREATE DATABASE "%s"', str_replace('"', '""', $test->name)));
        }

        return $test;
    }
}