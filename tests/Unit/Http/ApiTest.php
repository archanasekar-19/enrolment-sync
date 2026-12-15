<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Http;

use EnrolmentSync\Http\Api;
use EnrolmentSync\Http\Request;
use EnrolmentSync\Http\Response;
use EnrolmentSync\Http\UploadStore;
use PHPUnit\Framework\TestCase;

/** Routes that never need the database. */
final class ApiTest extends TestCase
{
    private string $uploadDir;

    protected function setUp(): void
    {
        $this->uploadDir = sys_get_temp_dir() . '/api-test-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->uploadDir . '/*') ?: []);
        @rmdir($this->uploadDir);
    }

    public function testHealth(): void
    {
        self::assertSame([200, '{"status":"ok"}'], $this->call(new Request('GET', '/api/health')));
    }

    public function testUnknownAddressIs404(): void
    {
        self::assertSame([404, '{"error":"Not found"}'], $this->call(new Request('GET', '/api/nope')));
    }

    public function testWrongMethodIs405(): void
    {
        self::assertSame([405, '{"error":"Use GET for this address"}'], $this->call(new Request('POST', '/api/health')));
    }

    public function testUploadWithoutAFileIs400(): void
    {
        self::assertSame(400, $this->call(new Request('POST', '/api/uploads'))[0]);
    }

    public function testTooLargeUploadIs413(): void
    {
        self::assertSame(413, $this->call(new Request('POST', '/api/uploads', uploadError: UPLOAD_ERR_INI_SIZE))[0]);
    }

    public function testUploadWithWrongColumnsIs422(): void
    {
        [$status, $body] = $this->call(new Request('POST', '/api/uploads', $this->file("a,b\n1,2\n")));

        self::assertSame(422, $status);
        self::assertStringContainsString('Missing required columns', $body);
    }

    public function testValidUploadIsStoredUnderARandomId(): void
    {
        $header = 'email,first_name,last_name,course_code,role,starts_at,ends_at,status,source_updated_at';
        [$status, $body] = $this->call(new Request('POST', '/api/uploads', $this->file($header . "\n")));

        self::assertSame(201, $status);
        $id = json_decode($body, true)['id'];
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $id);
        self::assertFileExists($this->uploadDir . '/' . $id . '.csv');
    }

    public function testIdsThatCouldEscapeTheUploadFolderAreRejected(): void
    {
        self::assertSame(404, $this->call(new Request('GET', '/api/uploads/..%2F..%2Fetc%2Fpasswd/preview'))[0]);
        self::assertSame(404, $this->call(new Request('GET', '/api/uploads/' . str_repeat('a', 32) . '/preview'))[0]);
    }

    /** @return array{int, string} */
    private function call(Request $request): array
    {
        $connect = static fn (): never => self::fail('Database must not be opened for this request');
        $response = (new Api(\Closure::fromCallable($connect), new UploadStore($this->uploadDir)))->handle($request);

        return [$response->status, trim(self::body($response))];
    }

    private static function body(Response $response): string
    {
        $out = fopen('php://memory', 'w+');
        $response->writeBody($out);
        rewind($out);

        return (string) stream_get_contents($out);
    }

    private function file(string $content): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, $content);

        return $path;
    }
}