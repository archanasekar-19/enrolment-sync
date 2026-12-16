<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Integration\Mcp;

use EnrolmentSync\Mcp\ImportTools;
use EnrolmentSync\Mcp\ToolFailure;
use EnrolmentSync\Tests\Integration\DatabaseTestCase;

final class ImportToolsTest extends DatabaseTestCase
{
    public function testPreviewChangesNothingAndIssuesAToken(): void
    {
        $file = $this->csv([$this->row('ana@x.nz'), $this->row('bad')]);

        $result = $this->tools()->call('preview_import', ['file' => $file]);

        self::assertSame(1, $result['summary']['create']);
        self::assertSame('invalid_email', $result['rows_needing_attention'][0]['reason']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $result['token']);
        self::assertSame(0, $this->rowsIn('enrolments'));
    }

    public function testApplyWithThePreviewTokenSavesOnce(): void
    {
        $tools = $this->tools();
        $file = $this->csv([$this->row('ana@x.nz')]);
        $token = $tools->call('preview_import', ['file' => $file])['token'];

        $applied = $tools->call('apply_import', ['file' => $file, 'token' => $token]);

        self::assertSame(1, $applied['summary']['create']);
        self::assertSame(1, $this->rowsIn('enrolments'));

        $this->expectException(ToolFailure::class);
        $this->expectExceptionMessage('already used');
        $tools->call('apply_import', ['file' => $file, 'token' => $token]);
    }

    public function testApplyIsRefusedWhenTheFileChangedAfterThePreview(): void
    {
        $tools = $this->tools();
        $file = $this->csv([$this->row('ana@x.nz')]);
        $token = $tools->call('preview_import', ['file' => $file])['token'];

        file_put_contents($file, self::HEADER . "\n" . $this->row('mallory@x.nz') . "\n");

        try {
            $tools->call('apply_import', ['file' => $file, 'token' => $token]);
            self::fail('apply_import should have been refused');
        } catch (ToolFailure $e) {
            self::assertStringContainsString('changed since it was previewed', $e->getMessage());
        }
        self::assertSame(0, $this->rowsIn('enrolments'));
    }

    public function testTokenForOneFileDoesNotWorkForAnother(): void
    {
        $tools = $this->tools();
        $previewed = $this->csv([$this->row('ana@x.nz')]);
        $other = $this->csv([$this->row('ben@x.nz')]);
        $token = $tools->call('preview_import', ['file' => $previewed])['token'];

        $this->expectException(ToolFailure::class);
        $tools->call('apply_import', ['file' => $other, 'token' => $token]);
    }

    private function tools(): ImportTools
    {
        return new ImportTools(fn () => $this->pdo);
    }
}