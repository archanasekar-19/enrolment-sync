<?php

declare(strict_types=1);

namespace EnrolmentSync\Cli;

/** Parsed and checked options for: import --file <csv> [--dry-run] [--format=json|text] */
final readonly class ImportOptions
{
    private const FORMATS = ['json', 'text'];

    private function __construct(
        public string $file,
        public bool $dryRun,
        public string $format,
    ) {
    }

    /**
     * Accepts both "--file x.csv" and "--file=x.csv" (same for --format).
     *
     * @param list<string> $args the arguments after "import"
     *
     * @throws UsageError
     */
    public static function parse(array $args): self
    {
        $file = null;
        $dryRun = false;
        $format = 'text';

        for ($i = 0, $count = count($args); $i < $count; $i++) {
            [$name, $value] = array_pad(explode('=', $args[$i], 2), 2, null);

            switch ($name) {
                case '--dry-run':
                    if ($value !== null) {
                        throw new UsageError('--dry-run does not take a value');
                    }
                    $dryRun = true;
                    break;
                case '--file':
                case '--format':
                    if ($value === null) {
                        $value = $args[++$i] ?? null;
                    }
                    if ($value === null || $value === '' || str_starts_with($value, '--')) {
                        throw new UsageError(sprintf('%s needs a value', $name));
                    }
                    if ($name === '--file') {
                        $file = $value;
                    } else {
                        $format = $value;
                    }
                    break;
                default:
                    throw new UsageError(sprintf('Unknown option "%s"', $args[$i]));
            }
        }

        if ($file === null) {
            throw new UsageError('--file is required');
        }
        if (!in_array($format, self::FORMATS, true)) {
            throw new UsageError(sprintf('--format must be json or text, got "%s"', $format));
        }

        return new self($file, $dryRun, $format);
    }
}