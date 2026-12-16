<?php

declare(strict_types=1);

namespace EnrolmentSync\Mcp;

/** The tool ran but could not do its job (bad file, refused token...). Reported to the agent as a tool error. */
final class ToolFailure extends \RuntimeException
{
}