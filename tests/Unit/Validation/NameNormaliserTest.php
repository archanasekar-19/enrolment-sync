<?php

declare(strict_types=1);

namespace EnrolmentSync\Tests\Unit\Validation;

use EnrolmentSync\Validation\NameNormaliser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NameNormaliserTest extends TestCase
{
    /** @return iterable<string, array{string, string}> */
    public static function names(): iterable
    {
        yield 'extra whitespace' => ["  Le   Roux\u{00A0}", 'Le Roux'];
        yield 'all upper case' => ['SOFIA', 'Sofia'];
        yield 'all lower case with accent' => ['josé', 'José'];
        yield 'apostrophe' => ["O'BRIEN", "O'Brien"];
        yield 'hyphen' => ['MARY-JANE', 'Mary-Jane'];
        yield 'deliberate capitals kept' => ['McDonald', 'McDonald'];
        yield 'deliberate lower case particle kept' => ['van der Berg', 'van der Berg'];
    }

    #[DataProvider('names')]
    public function testNormalises(string $raw, string $expected): void
    {
        self::assertSame($expected, (new NameNormaliser())->normalise($raw));
    }
}