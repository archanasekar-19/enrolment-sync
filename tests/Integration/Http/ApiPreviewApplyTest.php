<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Integration\Http;

use EnrolmentSync\Http\Api;
use EnrolmentSync\Http\Request;
use EnrolmentSync\Http\UploadStore;
use EnrolmentSync\Tests\Integration\DatabaseTestCase;

final class ApiPreviewApplyTest extends DatabaseTestCase
{
    private string $uploadDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->uploadDir = sys_get_temp_dir() . '/api-test-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->uploadDir . '/*') ?: []);
        @rmdir($this->uploadDir);
        parent::tearDown();
    }

    public function testPreviewShowsRowsWithMessagesAndASummaryAndSavesNothing(): void
    {
        $id = $this->upload([$this->row('ana@x.nz'), $this->row('bad')]);

        [$status, $result] = $this->json('GET', "/api/uploads/{$id}/preview");

        self::assertSame(200, $status);
        self::assertSame(['line' => 1, 'action' => 'create', 'reason' => 'ok', 'messages' => []], $result['rows'][0]);
        self::assertSame('invalid_email', $result['rows'][1]['reason']);
        self::assertSame('"bad" is not a valid email address', $result['rows'][1]['messages'][0]);
        self::assertSame(['create' => 1, 'update' => 0, 'unchanged' => 0, 'skip' => 1, 'conflict' => 0], $result['summary']);
        self::assertSame(0, $this->rowsIn('enrolments'));
    }

    public function testApplySavesAndAPreviewAfterwardsShowsNothingToDo(): void
    {
        $id = $this->upload([$this->row('ana@x.nz')]);

        [$status, $applied] = $this->json('POST', "/api/uploads/{$id}/apply");
        [, $again] = $this->json('GET', "/api/uploads/{$id}/preview");

        self::assertSame(200, $status);
        self::assertSame(1, $applied['summary']['create']);
        self::assertSame(1, $this->rowsIn('enrolments'));
        self::assertSame(1, $again['summary']['unchanged']);
    }

    
    public function testRejectsCsvListsSkippedAndConflictingRowsWithTheirOriginalValues(): void
    {
        $id = $this->upload([
            $this->row('ana@x.nz'),
            $this->row('bad'),
            $this->row('ben@x.nz', role: 'student'),
            $this->row('BEN@x.nz', role: 'teacher'),
        ]);

        $response = $this->api()->handle(new Request('GET', "/api/uploads/{$id}/rejects.csv"));
        $lines = explode("\n", trim($this->body($response)));

        self::assertSame('text/csv; charset=utf-8', $response->headers['Content-Type']);
        self::assertCount(4, $lines);
        self::assertStringStartsWith('line,action,reason,details,email,', $lines[0]);
        self::assertStringStartsWith('2,skip,invalid_email,', $lines[1]);
        self::assertStringStartsWith('3,conflict,role_conflict_in_file,', $lines[2]);
        self::assertStringContainsString(',BEN@x.nz,', $lines[3]);
    }

    public function testUnknownUploadIs404(): void
    {
        self::assertSame(404, $this->json('GET', '/api/uploads/' . str_repeat('a', 32) . '/preview')[0]);
    }

    /** @param list<string> $rows */
    private function upload(array $rows): string
    {
        $response = $this->api()->handle(new Request('POST', '/api/uploads', $this->csv($rows)));
        self::assertSame(201, $response->status);

        return json_decode($this->body($response), true)['id'];
    }

    /** @return array{int, array<string, mixed>} */
    private function json(string $method, string $path): array
    {
        $response = $this->api()->handle(new Request($method, $path));

        return [$response->status, json_decode($this->body($response), true)];
    }

    private function api(): Api
    {
        return new Api(fn () => $this->pdo, new UploadStore($this->uploadDir));
    }

    private function body(\EnrolmentSync\Http\Response $response): string
    {
        $out = fopen('php://memory', 'w+');
        $response->writeBody($out);
        rewind($out);

        return (string) stream_get_contents($out);
    }
}