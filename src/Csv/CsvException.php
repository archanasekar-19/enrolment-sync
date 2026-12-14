<?php

declare(strict_types=1);

namespace EnrolmentSync\Csv;

/** The file as a whole can't be read: missing, unreadable, empty, or wrong columns. */
final class CsvException extends \RuntimeException
{
}