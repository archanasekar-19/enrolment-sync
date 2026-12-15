<?php

declare(strict_types=1);

namespace EnrolmentSync\Cli;

/** The command line was typed wrongly (exit code 2), as opposed to the work failing (exit code 1). */
final class UsageError extends \InvalidArgumentException
{
}