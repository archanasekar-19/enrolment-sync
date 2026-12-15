<?php

declare(strict_types=1);

namespace EnrolmentSync\Import;

/** What will happen to a row. The values are the exact strings printed in the JSON output. */
enum Action: string
{
    case Create = 'create';
    case Update = 'update';
    case Unchanged = 'unchanged';
    case Skip = 'skip';
    case Conflict = 'conflict';
}