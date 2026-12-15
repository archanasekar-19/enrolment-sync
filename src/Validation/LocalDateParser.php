<?php

declare(strict_types=1);

namespace EnrolmentSync\Validation;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Turns the institution's local timestamps into UTC.
 *
 * Accepted: 2027-02-01T09:00:00, 2027-02-01 09:00:00, 2027-02-01T09:00, 2027-02-01,
 * optional fractional seconds (dropped), optional explicit offset (Z, +13:00) which is honoured.
 */
final class LocalDateParser
{
    private const PATTERN = '/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2})(?:\.\d+)?)?)?(Z|[+-]\d{2}:?\d{2})?$/';

    private readonly DateTimeZone $localZone;
    private readonly DateTimeZone $utc;

    public function __construct(string $localZone = 'Pacific/Auckland')
    {
        $this->localZone = new DateTimeZone($localZone);
        $this->utc = new DateTimeZone('UTC');
    }

    /**
     * @param bool $endOfDay for date-only values: true gives 23:59:59, false gives 00:00:00
     *
     * @throws InvalidDate
     */
    public function toUtc(string $value, bool $endOfDay = false): DateTimeImmutable
    {
        $value = Text::clean($value);
        if (preg_match(self::PATTERN, $value, $m) !== 1) {
            throw new InvalidDate(sprintf('"%s" is not an ISO-8601 date and time', $value));
        }

        [$year, $month, $day] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        $hasTime = ($m[4] ?? '') !== '';
        [$hour, $minute, $second] = $hasTime
            ? [(int) $m[4], (int) $m[5], (int) ($m[6] ?? 0)]
            : ($endOfDay ? [23, 59, 59] : [0, 0, 0]);

        if (!checkdate($month, $day, $year) || $hour > 23 || $minute > 59 || $second > 59) {
            throw new InvalidDate(sprintf('"%s" is not a real date or time', $value));
        }

        $wallClock = sprintf('%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second);
        $offset = $m[7] ?? '';

        $moment = $offset !== ''
            ? new DateTimeImmutable($wallClock, new DateTimeZone($offset === 'Z' ? 'UTC' : $offset))
            : $this->fromLocalWallClock($wallClock, $value);

        return $moment->setTimezone($this->utc);
    }

    private function fromLocalWallClock(string $wallClock, string $original): DateTimeImmutable
    {
        $moment = new DateTimeImmutable($wallClock, $this->localZone);

        // Spring forward: a skipped time (e.g. 02:30 on the September change) does not exist.
        // PHP silently moves it an hour later, so compare what we asked for with what we got.
        if ($moment->format('Y-m-d H:i:s') !== $wallClock) {
            throw new InvalidDate(sprintf(
                '"%s" does not exist in %s (skipped by the daylight saving change)',
                $original,
                $this->localZone->getName(),
            ));
        }

        // Fall back: a repeated time (e.g. 02:30 on the April change) happens twice.
        // PHP picks the later one; we choose the earlier, daylight-saving occurrence.
        $hourEarlier = $moment->setTimestamp($moment->getTimestamp() - 3600);
        if ($hourEarlier->format('Y-m-d H:i:s') === $wallClock) {
            return $hourEarlier;
        }

        return $moment;
    }
}