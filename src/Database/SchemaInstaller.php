<?php

declare(strict_types=1);

namespace EnrolmentSync\Database;

use PDO;

final class SchemaInstaller
{
    public function __construct(
        private readonly string $schemaFile = __DIR__ . '/../../schema/schema.sql',
    ) {
    }

    public function install(PDO $pdo): void
    {
        $sql = @file_get_contents($this->schemaFile);
        if ($sql === false) {
            throw new \RuntimeException(sprintf('Cannot read schema file: %s', $this->schemaFile));
        }

        $pdo->beginTransaction();
        try {
            // Two create-schema runs at the same time could both try to create the
            // same table. This lock makes the second one wait for the first.
            $pdo->exec("SELECT pg_advisory_xact_lock(hashtext('enrolment-sync:schema'))");
            $pdo->exec($sql);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}