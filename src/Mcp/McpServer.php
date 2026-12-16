<?php

declare(strict_types=1);

namespace EnrolmentSync\Mcp;

use EnrolmentSync\Config\ConfigException;
use EnrolmentSync\Csv\CsvException;

/**
 * A minimal MCP server over stdio: JSON-RPC 2.0, one JSON message per line.
 * stdout carries protocol messages only; anything for humans goes to stderr.
 *
 * Supports: initialize, ping, tools/list, tools/call (and ignores notifications).
 */
final class McpServer
{
    private const SUPPORTED_VERSIONS = ['2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05'];
    private const PARSE_ERROR = -32700;
    private const INVALID_REQUEST = -32600;
    private const METHOD_NOT_FOUND = -32601;
    private const INVALID_PARAMS = -32602;

    /**
     * @param resource $in
     * @param resource $out
     * @param resource $log
     */
    public function __construct(
        private readonly ImportTools $tools,
        private readonly mixed $in,
        private readonly mixed $out,
        private readonly mixed $log,
    ) {
    }

    public function run(): void
    {
        while (($line = fgets($this->in)) !== false) {
            if (trim($line) === '') {
                continue;
            }
            $response = $this->handleLine($line);
            if ($response !== null) {
                fwrite($this->out, json_encode($response, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
                fflush($this->out);
            }
        }
    }

    /** @return array<string, mixed>|null the response, or null for notifications */
    public function handleLine(string $line): ?array
    {
        try {
            $message = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return self::error(null, self::PARSE_ERROR, 'Parse error: not valid JSON');
        }

        if (!is_array($message) || ($message['jsonrpc'] ?? null) !== '2.0' || !is_string($message['method'] ?? null)) {
            return self::error($message['id'] ?? null, self::INVALID_REQUEST, 'Invalid JSON-RPC request');
        }

        if (!array_key_exists('id', $message)) {
            return null; // a notification, e.g. notifications/initialized: no reply allowed
        }

        $id = $message['id'];
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        return match ($message['method']) {
            'initialize' => self::result($id, $this->initialize($params)),
            'ping' => self::result($id, new \stdClass()),
            'tools/list' => self::result($id, ['tools' => $this->tools->definitions()]),
            'tools/call' => $this->callTool($id, $params),
            default => self::error($id, self::METHOD_NOT_FOUND, sprintf('Method not found: %s', $message['method'])),
        };
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    private function initialize(array $params): array
    {
        $requested = $params['protocolVersion'] ?? null;

        return [
            'protocolVersion' => in_array($requested, self::SUPPORTED_VERSIONS, true) ? $requested : self::SUPPORTED_VERSIONS[0],
            'capabilities' => ['tools' => new \stdClass()],
            'serverInfo' => ['name' => 'enrolment-sync', 'version' => '1.0.0'],
            'instructions' => 'Call preview_import first and show the result to a person. '
                . 'apply_import only works with the token from that preview, for the same unchanged file.',
        ];
    }

    /**
     * Problems with the tool's work are reported inside a normal result with isError,
     * so the agent can read the message and react. Protocol mistakes are JSON-RPC errors.
     *
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    private function callTool(mixed $id, array $params): array
    {
        $name = $params['name'] ?? null;
        $arguments = $params['arguments'] ?? [];
        if (!is_string($name) || !is_array($arguments)) {
            return self::error($id, self::INVALID_PARAMS, 'tools/call needs a "name" and an "arguments" object');
        }

        try {
            $data = $this->tools->call($name, $arguments);

            return self::result($id, [
                'content' => [['type' => 'text', 'text' => json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]],
                'structuredContent' => $data,
                'isError' => false,
            ]);
        } catch (UnknownTool $e) {
            return self::error($id, self::INVALID_PARAMS, $e->getMessage());
        } catch (ToolFailure | CsvException $e) {
            return self::toolError($id, $e->getMessage());
        } catch (ConfigException | \PDOException $e) {
            fwrite($this->log, 'enrolment-sync mcp: ' . $e->getMessage() . "\n");

            return self::toolError($id, 'The database is not available.');
        } catch (\Throwable $e) {
            fwrite($this->log, 'enrolment-sync mcp: ' . $e . "\n");

            return self::toolError($id, 'Unexpected error while running the tool.');
        }
    }

    /** @return array<string, mixed> */
    private static function result(mixed $id, mixed $result): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    /** @return array<string, mixed> */
    private static function error(mixed $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }

    /** @return array<string, mixed> */
    private static function toolError(mixed $id, string $message): array
    {
        return self::result($id, ['content' => [['type' => 'text', 'text' => $message]], 'isError' => true]);
    }
}