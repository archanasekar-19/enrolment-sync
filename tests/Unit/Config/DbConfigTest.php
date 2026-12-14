<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Config;

use EnrolmentSync\Config\ConfigException;
use EnrolmentSync\Config\DbConfig;
use PHPUnit\Framework\TestCase;

final class DbConfigTest extends TestCase
{
    public function testBuildsDsnFromEnvironment(): void
    {
        $config = DbConfig::fromEnvironment([
            'DB_HOST' => 'db', 'DB_PORT' => '5433', 'DB_NAME' => 'sync',
            'DB_USER' => 'u', 'DB_PASSWORD' => 'p',
        ]);

        self::assertSame('pgsql:host=db;port=5433;dbname=sync', $config->dsn());
        self::assertSame('p', $config->password);
    }

    public function testPortDefaultsTo5432(): void
    {
        $config = DbConfig::fromEnvironment(['DB_HOST' => 'db', 'DB_NAME' => 'n', 'DB_USER' => 'u']);

        self::assertSame(5432, $config->port);
    }

    public function testReportsEveryMissingSetting(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('Missing database settings: DB_HOST, DB_USER');

        DbConfig::fromEnvironment(['DB_NAME' => 'n']);
    }

    public function testRejectsNonNumericPort(): void
    {
        $this->expectException(ConfigException::class);

        DbConfig::fromEnvironment(['DB_HOST' => 'db', 'DB_NAME' => 'n', 'DB_USER' => 'u', 'DB_PORT' => 'abc']);
    }
}