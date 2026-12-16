<?php

declare(strict_types=1);

namespace EnrolmentSync\Mcp;

final class UnknownTool extends \InvalidArgumentException
{
    public function __construct(public readonly string $tool)
    {
        parent::__construct(sprintf('Unknown tool "%s"', $tool));
    }
}