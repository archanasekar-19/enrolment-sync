<?php

declare(strict_types=1);

namespace EnrolmentSync\Http;

use EnrolmentSync\Import\Action;
use EnrolmentSync\Import\RowOutcome;

/**
 * The API's result shape: every row with its messages, then the totals.
 * {"rows":[{"line":1,"action":"create","reason":"ok","messages":[]}],"summary":{"create":1,...}}
 * Written row by row, so a 200k-row file never sits in memory as one big array.
 */
final class OutcomeJson
{
    /**
     * @param resource             $out
     * @param iterable<RowOutcome> $outcomes
     */
    public function write($out, iterable $outcomes): void
    {
        $summary = array_fill_keys(array_map(static fn (Action $a): string => $a->value, Action::cases()), 0);

        fwrite($out, '{"rows":[');
        $first = true;
        foreach ($outcomes as $outcome) {
            $summary[$outcome->action->value]++;
            fwrite($out, ($first ? '' : ',') . json_encode([
                'line' => $outcome->line,
                'action' => $outcome->action->value,
                'reason' => $outcome->reason->value,
                'messages' => $outcome->messages,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            $first = false;
        }
        fwrite($out, '],"summary":' . json_encode($summary, JSON_THROW_ON_ERROR) . "}\n");
    }
}