<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Validation;

use EnrolmentSync\Validation\EmailNormaliser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailNormaliserTest extends TestCase
{
    public function testTrimsAndLowerCases(): void
    {
        self::assertSame('ana@x.nz', (new EmailNormaliser())->normalise("  Ana@X.NZ\u{00A0}"));
    }

    /** @return iterable<string, array{string, bool}> */
    public static function emails(): iterable
    {
        yield 'plain' => ['user1@example.com', true];
        yield 'unicode local part' => ['ü@example.com', true];
        yield 'two at signs' => ['john@example.com@example.com', false];
        yield 'inner space' => ['a b@example.com', false];
        yield 'no domain dot' => ['ana@x', false];
        yield 'no at sign' => ['example.com', false];
    }

    #[DataProvider('emails')]
    public function testValidity(string $email, bool $expected): void
    {
        $emails = new EmailNormaliser();

        self::assertSame($expected, $emails->isValid($emails->normalise($email)));
    }
}