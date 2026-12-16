<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Mcp;

use EnrolmentSync\Mcp\ImportTools;
use EnrolmentSync\Mcp\McpServer;
use PHPUnit\Framework\TestCase;

/** The protocol itself, with tools that must never reach the database. */
final class McpServerTest extends TestCase
{
    public function testInitializeAgreesOnTheClientsProtocolVersion(): void
    {
        $response = $this->send(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-06-18']]);

        self::assertSame('2025-06-18', $response['result']['protocolVersion']);
        self::assertSame('enrolment-sync', $response['result']['serverInfo']['name']);
    }

    public function testUnknownProtocolVersionGetsTheNewestSupported(): void
    {
        $response = $this->send(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '1999-01-01']]);

        self::assertSame('2025-11-25', $response['result']['protocolVersion']);
    }

    public function testNotificationsGetNoReply(): void
    {
        self::assertNull($this->server()->handleLine('{"jsonrpc":"2.0","method":"notifications/initialized"}'));
    }

    public function testListsTheTwoTools(): void
    {
        $response = $this->send(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list']);

        self::assertSame(['preview_import', 'apply_import'], array_column($response['result']['tools'], 'name'));
    }

    public function testApplyWithoutAValidTokenIsRefused(): void
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($file, "email\n");

        $response = $this->send(['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => [
            'name' => 'apply_import',
            'arguments' => ['file' => $file, 'token' => 'made-up'],
        ]]);
        unlink($file);

        self::assertTrue($response['result']['isError']);
        self::assertStringContainsString('Run preview_import first', $response['result']['content'][0]['text']);
    }

    public function testMissingArgumentIsAToolError(): void
    {
        $response = $this->send(['jsonrpc' => '2.0', 'id' => 4, 'method' => 'tools/call', 'params' => ['name' => 'apply_import', 'arguments' => []]]);

        self::assertTrue($response['result']['isError']);
        self::assertStringContainsString('"file" is required', $response['result']['content'][0]['text']);
    }

    public function testProtocolMistakesAreJsonRpcErrors(): void
    {
        self::assertSame(-32700, $this->server()->handleLine('not json')['error']['code']);
        self::assertSame(-32601, $this->send(['jsonrpc' => '2.0', 'id' => 5, 'method' => 'nope'])['error']['code']);
        self::assertSame(-32602, $this->send(['jsonrpc' => '2.0', 'id' => 6, 'method' => 'tools/call', 'params' => ['name' => 'nope']])['error']['code']);
    }

    /**
     * @param array<string, mixed> $message
     *
     * @return array<string, mixed>
     */
    private function send(array $message): array
    {
        return (array) $this->server()->handleLine(json_encode($message, JSON_THROW_ON_ERROR));
    }

    private function server(): McpServer
    {
        $connect = static fn (): never => self::fail('Database must not be opened for this message');
        $stream = fopen('php://memory', 'w+');

        return new McpServer(new ImportTools(\Closure::fromCallable($connect)), $stream, $stream, $stream);
    }
}