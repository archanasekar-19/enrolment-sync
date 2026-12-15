<?php

declare(strict_types=1);

namespace EnrolmentSync\Http;

/** A problem the client can fix, with the HTTP status that describes it. */
final class HttpError extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status)
    {
        parent::__construct($message);
    }
}