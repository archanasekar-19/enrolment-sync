<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Mcp;

use EnrolmentSync\Mcp\PreviewTokens;
use PHPUnit\Framework\TestCase;

final class PreviewTokensTest extends TestCase
{
    public function testTokenWorksOnceForTheSameContent(): void
    {
        $tokens = new PreviewTokens();
        $token = $tokens->issue('hash-a');

        self::assertNull($tokens->redeem($token, 'hash-a'));
        self::assertStringContainsString('already used', (string) $tokens->redeem($token, 'hash-a'));
    }

    public function testTokenIsRefusedWhenTheFileChanged(): void
    {
        $tokens = new PreviewTokens();
        $token = $tokens->issue('hash-a');

        self::assertStringContainsString('changed since it was previewed', (string) $tokens->redeem($token, 'hash-b'));
    }

    public function testMadeUpTokenIsRefused(): void
    {
        self::assertStringContainsString('Unknown', (string) (new PreviewTokens())->redeem('made-up', 'hash-a'));
    }

    public function testTokenExpires(): void
    {
        $now = 1_000;
        $tokens = new PreviewTokens(lifetimeSeconds: 60, clock: static function () use (&$now): int {
            return $now;
        });
        $token = $tokens->issue('hash-a');

        $now += 61;

        self::assertStringContainsString('expired', (string) $tokens->redeem($token, 'hash-a'));
    }
}