<?php

declare(strict_types=1);

namespace EnrolmentSync\Import;

use EnrolmentSync\Database\EnrolmentStore;
use PDO;

/**
 * The shared import core used by the CLI, the HTTP API and the MCP server.
 *
 * preview(): classifies every row against the file and the database, changes nothing.
 * apply():   does the same inside one locked transaction and writes the creates and updates.
 */
final class Importer
{
    private const BATCH_SIZE = 500;

    private const LOCK = "SELECT pg_advisory_xact_lock(hashtext('enrolment-sync:import'))";

    private readonly EnrolmentStore $store;

    public function __construct(
        private readonly PDO $pdo,
        private readonly FileClassifier $classifier = new FileClassifier(),
        private readonly StoredComparison $comparison = new StoredComparison(),
    ) {
        $this->store = new EnrolmentStore($pdo);
    }

    /**
     * Runs in a READ ONLY transaction, so the database itself refuses any write.
     *
     * @return \Generator<int, RowOutcome>
     */
    public function preview(string $path): \Generator
    {
        $rows = $this->classifier->classify($path);
        $this->pdo->exec('START TRANSACTION READ ONLY');

        return $this->previewRows($rows);
    }

    
    /**
     * One transaction for the whole file: either every change is saved or none is.
     * The advisory lock makes a second import wait until the first has finished,
     * then compare against the first one's results.
     *
     * @return \Generator<int, RowOutcome>
     */
    public function apply(string $path): \Generator
    {
        $rows = $this->classifier->classify($path);
        $this->pdo->beginTransaction();
        $this->pdo->exec(self::LOCK);

        return $this->applyRows($rows);
    }

    /**
     * @param iterable<RowOutcome> $rows
     *
     * @return \Generator<int, RowOutcome>
     */
    private function previewRows(iterable $rows): \Generator
    {
        try {
            yield from $this->compareInBatches($rows);
        } finally {
            $this->pdo->exec('ROLLBACK');
        }
    }

    
    /**
     * @param iterable<RowOutcome> $rows
     *
     * @return \Generator<int, RowOutcome>
     */
    private function applyRows(iterable $rows): \Generator
    {
        $finished = false;
        try {
            foreach ($this->compareInBatches($rows) as $outcome) {
                if (($outcome->action === Action::Create || $outcome->action === Action::Update) && $outcome->enrolment !== null) {
                    $this->store->save($outcome->enrolment);
                }
                yield $outcome;
            }
            $this->pdo->commit();
            $finished = true;
        } finally {
            if (!$finished && $this->pdo->inTransaction()) {
                $this->pdo->rollBack(); // an error, or the caller stopped early: save nothing
            }
        }
    }

    /**
     * Collects rows in batches so the database is asked once per batch, and
     * still hands them back one by one, in file order.
     *
     * @param iterable<RowOutcome> $rows
     *
     * @return \Generator<int, RowOutcome>
     */
    private function compareInBatches(iterable $rows): \Generator
    {
        $batch = [];
        foreach ($rows as $row) {
            $batch[] = $row;
            if (count($batch) === self::BATCH_SIZE) {
                yield from $this->compareBatch($batch);
                $batch = [];
            }
        }
        yield from $this->compareBatch($batch);
    }

    /**
     * @param list<RowOutcome> $batch
     *
     * @return list<RowOutcome>
     */
    private function compareBatch(array $batch): array
    {
        $candidates = [];
        foreach ($batch as $row) {
            if ($row->action === Action::Create && $row->enrolment !== null) {
                $candidates[] = $row->enrolment;
            }
        }
        $stored = $this->store->findExisting($candidates);

        return array_map(
            fn (RowOutcome $row): RowOutcome => $this->comparison->decide(
                $row,
                $row->enrolment === null ? null : ($stored[EnrolmentStore::key($row->enrolment->email, $row->enrolment->courseCode)] ?? null),
            ),
            $batch,
        );
    }
}