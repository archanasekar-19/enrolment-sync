<?php

declare(strict_types=1);

namespace EnrolmentSync\Cli;

use EnrolmentSync\Import\Action;
use EnrolmentSync\Import\RowOutcome;

/** Writes row outcomes as they are produced, so even huge files are never held in memory. */
final class OutcomePrinter
{
    /**
     * Exactly the shape from the brief: {"rows":[{"line":1,"action":"create","reason":"ok"}]}
     *
     * @param resource            $out
     * @param iterable<RowOutcome> $outcomes
     */
    public function json($out, iterable $outcomes): void
    {
        fwrite($out, '{"rows":[');
        $first = true;
        foreach ($outcomes as $outcome) {
            fwrite($out, ($first ? '' : ',') . json_encode([
                'line' => $outcome->line,
                'action' => $outcome->action->value,
                'reason' => $outcome->reason->value,
            ], JSON_THROW_ON_ERROR));
            $first = false;
        }
        fwrite($out, "]}\n");
    }

    /**
     * One line per row, with the details for rows that are skipped or in conflict, then a summary.
     *
     * @param resource            $out
     * @param iterable<RowOutcome> $outcomes
     */
    public function text($out, iterable $outcomes): void
    {
        $counts = array_fill_keys(array_map(static fn (Action $a): string => $a->value, Action::cases()), 0);

        foreach ($outcomes as $outcome) {
            $counts[$outcome->action->value]++;
            $details = $outcome->messages === [] ? '' : ' - ' . implode('; ', $outcome->messages);
            fwrite($out, sprintf("line %d: %s (%s)%s\n", $outcome->line, $outcome->action->value, $outcome->reason->value, $details));
        }

        $summary = [];
        foreach ($counts as $action => $count) {
            $summary[] = sprintf('%d %s', $count, $action);
        }
        fwrite($out, sprintf("\nSummary: %s\n", implode(', ', $summary)));
    }
}