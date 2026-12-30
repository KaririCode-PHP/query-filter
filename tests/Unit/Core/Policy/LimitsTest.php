<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Policy;

use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Exception\InvalidPolicyException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Limits::class)]
#[CoversClass(InvalidPolicyException::class)]
final class LimitsTest extends TestCase
{
    #[Test]
    public function theDefaultsKeepAQueryCheap(): void
    {
        $limits = new Limits();

        self::assertSame(
            [20, 2, 100, 256, 3, 20, 100, 10_000],
            [$limits->maxConditions, $limits->maxDepth, $limits->maxListSize, $limits->maxTextLength, $limits->maxSorts, $limits->defaultPageSize, $limits->maxPageSize, $limits->maxWindow],
        );
    }

    #[Test]
    public function everyLimitMayBeOne(): void
    {
        $limits = new Limits(maxConditions: 1, maxDepth: 1, maxListSize: 1, maxTextLength: 1, maxSorts: 1, defaultPageSize: 1, maxPageSize: 1, maxWindow: 1);

        self::assertSame(1, $limits->maxWindow);
    }

    /** @return iterable<string, array{array<string, int>}> */
    public static function zeroes(): iterable
    {
        foreach (['maxConditions', 'maxDepth', 'maxListSize', 'maxTextLength', 'maxSorts', 'defaultPageSize', 'maxPageSize', 'maxWindow'] as $name) {
            yield $name => [[$name => 0]];
        }
    }

    /** @param array<string, int> $arguments */
    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('zeroes')]
    public function aLimitBelowOneIsRefused(array $arguments): void
    {
        $this->expectExceptionObject(InvalidPolicyException::limitBelowOne());

        new Limits(...$arguments);
    }

    #[Test]
    #[Group('fail-closed')]
    public function theDefaultPageFitsTheLargestAndTheLargestFitsTheWindow(): void
    {
        $refused = 0;

        foreach ([['defaultPageSize' => 101], ['maxPageSize' => 10_001], ['defaultPageSize' => 10, 'maxPageSize' => 9]] as $arguments) {
            try {
                new Limits(...$arguments);
            } catch (InvalidPolicyException $error) {
                ++$refused;
                self::assertSame(QueryFilterCode::InvalidPolicy, $error->errorCode);
                self::assertSame('[QF_4370] The default page size is at most the largest, and the largest at most the window.', $error->getMessage());
            }
        }

        self::assertSame(3, $refused);
        self::assertSame(100, (new Limits(defaultPageSize: 100))->defaultPageSize);
        self::assertSame(10_000, (new Limits(maxPageSize: 10_000, maxWindow: 10_000))->maxPageSize);
    }
}
