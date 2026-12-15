<?php

declare(strict_types=1);

namespace EnrolmentSync\Import;

/**
 * Turns a row that would be created (judging by the file alone) into
 * create, update, unchanged or stale, by comparing it with what is stored.
 */
final class StoredComparison
{
    public function decide(RowOutcome $row, ?StoredRecord $stored): RowOutcome
    {
        $new = $row->enrolment;
        if ($row->action !== Action::Create || $new === null) {
            return $row; // skips and conflicts are already decided by the file
        }
        if ($stored === null || !$stored->hasEnrolment()) {
            return $row;
        }

        $rowUpdatedAt = $new->sourceUpdatedAt->getTimestamp();
        if ($rowUpdatedAt < $stored->updatedAt) {
            return new RowOutcome($row->line, Action::Skip, Reason::StaleSource, $new, [sprintf(
                'the database already has a newer version (source_updated_at %s UTC)',
                gmdate('Y-m-d H:i:s', (int) $stored->updatedAt),
            )]);
        }

        $changed = $this->changedFields($new, $stored);
        if ($changed === []) {
            return new RowOutcome($row->line, Action::Unchanged, Reason::Ok, $new);
        }

        return new RowOutcome($row->line, Action::Update, Reason::Ok, $new, [
            'changes: ' . implode(', ', $changed),
        ]);
    }

    /** @return list<string> */
    private function changedFields(Enrolment $new, StoredRecord $stored): array
    {
        $changed = [];
        $compare = [
            'role' => [$new->role, $stored->role],
            'status' => [$new->status, $stored->status],
            'starts_at' => [$new->startsAt->getTimestamp(), $stored->startsAt],
            'ends_at' => [$new->endsAt->getTimestamp(), $stored->endsAt],
            'source_updated_at' => [$new->sourceUpdatedAt->getTimestamp(), $stored->updatedAt],
        ];

        // A person's name is shared by all their enrolments, so it only changes when
        // this row is strictly newer than the name already stored (see EnrolmentStore::save).
        if ($new->sourceUpdatedAt->getTimestamp() > $stored->personUpdatedAt) {
            $compare['first_name'] = [$new->firstName, $stored->firstName];
            $compare['last_name'] = [$new->lastName, $stored->lastName];
        }

        foreach ($compare as $field => [$newValue, $storedValue]) {
            if ($newValue !== $storedValue) {
                $changed[] = $field;
            }
        }

        return $changed;
    }
}