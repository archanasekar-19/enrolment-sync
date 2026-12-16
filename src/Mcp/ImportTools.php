<?php

declare(strict_types=1);

namespace EnrolmentSync\Mcp;

use EnrolmentSync\Import\Action;
use EnrolmentSync\Import\Importer;
use EnrolmentSync\Import\RowOutcome;
use PDO;

/**
 * The two MCP tools. Both use the same Importer as the CLI and the HTTP API.
 * They return a summary and the rows that need a person's attention, not every
 * row: an agent does not need 200,000 "create ok" lines.
 */
final class ImportTools
{
    private const ATTENTION_LIMIT = 50;

    /** @param \Closure(): PDO $connect */
    public function __construct(
        private readonly \Closure $connect,
        private readonly PreviewTokens $tokens = new PreviewTokens(),
    ) {
    }

    /** @return list<array{name: string, description: string, inputSchema: array<string, mixed>}> */
    public function definitions(): array
    {
        $file = ['type' => 'string', 'description' => 'Path to the enrolment CSV export, as seen by the server.'];

        return [
            [
                'name' => 'preview_import',
                'description' => 'Check an enrolment CSV against the database without changing anything. '
                    . 'Returns what would happen to each row and a token that apply_import needs.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => ['file' => $file],
                    'required' => ['file'],
                    'additionalProperties' => false,
                ],
            ],
            [
                'name' => 'apply_import',
                'description' => 'Apply an enrolment CSV that was previewed. Requires the token from '
                    . 'preview_import for the same, unchanged file. Each token works once.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'file' => $file,
                        'token' => ['type' => 'string', 'description' => 'The token returned by preview_import.'],
                    ],
                    'required' => ['file', 'token'],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array<string, mixed> the tool result; tool failures are reported as data, not thrown
     *
     * @throws UnknownTool
     */
    public function call(string $name, array $arguments): array
    {
        return match ($name) {
            'preview_import' => $this->preview($arguments),
            'apply_import' => $this->apply($arguments),
            default => throw new UnknownTool($name),
        };
    }

    /** @param array<string, mixed> $arguments */
    private function preview(array $arguments): array
    {
        $file = self::stringArgument($arguments, 'file');
        $hash = self::fileHash($file);

        $result = $this->summarise((new Importer(($this->connect)()))->preview($file));
        $result['token'] = $this->tokens->issue($hash);
        $result['next_step'] = 'Review the rows needing attention. To save the changes, call apply_import with this file and token.';

        return $result;
    }

    /** @param array<string, mixed> $arguments */
    private function apply(array $arguments): array
    {
        $file = self::stringArgument($arguments, 'file');
        $token = self::stringArgument($arguments, 'token');

        $refusal = $this->tokens->redeem($token, self::fileHash($file));
        if ($refusal !== null) {
            throw new ToolFailure($refusal);
        }

        return $this->summarise((new Importer(($this->connect)()))->apply($file));
    }

    /**
     * @param iterable<RowOutcome> $outcomes
     *
     * @return array{summary: array<string, int>, rows_needing_attention: list<array<string, mixed>>, rows_not_shown: int}
     */
    private function summarise(iterable $outcomes): array
    {
        $summary = array_fill_keys(array_map(static fn (Action $a): string => $a->value, Action::cases()), 0);
        $attention = [];
        $notShown = 0;

        foreach ($outcomes as $outcome) {
            $summary[$outcome->action->value]++;
            if ($outcome->action === Action::Create || $outcome->action === Action::Unchanged) {
                continue;
            }
            if (count($attention) < self::ATTENTION_LIMIT) {
                $attention[] = [
                    'line' => $outcome->line,
                    'action' => $outcome->action->value,
                    'reason' => $outcome->reason->value,
                    'messages' => $outcome->messages,
                ];
            } else {
                $notShown++;
            }
        }

        return ['summary' => $summary, 'rows_needing_attention' => $attention, 'rows_not_shown' => $notShown];
    }

    /** @param array<string, mixed> $arguments */
    private static function stringArgument(array $arguments, string $name): string
    {
        $value = $arguments[$name] ?? null;
        if (!is_string($value) || trim($value) === '') {
            throw new ToolFailure(sprintf('"%s" is required and must be a non-empty string.', $name));
        }

        return $value;
    }

    private static function fileHash(string $file): string
    {
        $hash = is_file($file) ? @hash_file('sha256', $file) : false;
        if ($hash === false) {
            throw new ToolFailure(sprintf('Cannot read the file "%s".', $file));
        }

        return $hash;
    }
}