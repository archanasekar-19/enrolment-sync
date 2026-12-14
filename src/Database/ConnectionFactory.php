<?php

declare(strict_types=1);

namespace EnrolmentSync\Database;

use EnrolmentSync\Config\DbConfig;
use PDO;

final class ConnectionFactory
{
    public static function create(DbConfig $config): PDO
    {
        $pdo = new PDO($config->dsn(), $config->user, $config->password, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // every DB error becomes an exception
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
        ]);

        // Make the session read and write timestamps in UTC, whatever the server default is.
        $pdo->exec("SET TIME ZONE 'UTC'");

        return $pdo;
    }
}