<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Ast;

use KaririCode\QueryFilter\Core\Ast\Page;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Page::class)]
final class PageTest extends TestCase
{
    #[Test]
    public function aPageStartsAfterThePagesBeforeIt(): void
    {
        self::assertSame([1, 20, 0], [(new Page())->number, (new Page())->size, (new Page())->offset()]);
        self::assertSame(40, (new Page(3, 20))->offset());
        self::assertSame(0, (new Page(1, 1))->offset());
    }

    #[Test]
    public function theLastOffsetPhpCanHoldIsAllowed(): void
    {
        $size = 1_000;
        $number = intdiv(PHP_INT_MAX, $size) + 1;

        self::assertSame(($number - 1) * $size, (new Page($number, $size))->offset());
    }

    #[Test]
    #[Group('fail-closed')]
    public function aNumberOrASizeBelowOneOrAnOffsetPastPhpIntMaxIsRefused(): void
    {
        foreach ([[0, 20], [1, 0], [-1, 20], [intdiv(PHP_INT_MAX, 1_000) + 2, 1_000]] as [$number, $size]) {
            try {
                new Page($number, $size);
                self::fail("page {$number} of {$size}");
            } catch (UnsupportedQueryException $error) {
                self::assertSame('[QF_4372] A page number and size are 1 or more, and the offset fits in an int.', $error->getMessage());
            }
        }
    }
}
