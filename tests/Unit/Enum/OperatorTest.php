<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Enum;

use KaririCode\QueryFilter\Enum\Operator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Operator::class)]
final class OperatorTest extends TestCase
{
    #[Test]
    public function theQueryNamesEachOperatorByItsValue(): void
    {
        self::assertSame(
            ['eq', 'ne', 'gt', 'gte', 'lt', 'lte', 'in', 'nin', 'contains', 'starts_with', 'ends_with', 'exists'],
            array_map(static fn(Operator $operator): string => $operator->value, Operator::cases()),
        );
    }

    #[Test]
    public function eachOperatorBelongsToItsKind(): void
    {
        $kinds = [];

        foreach (Operator::cases() as $operator) {
            $kinds[$operator->value] = [$operator->takesList(), $operator->matchesText(), $operator->ordersValues()];
        }

        self::assertSame([
            'eq' => [false, false, false],
            'ne' => [false, false, false],
            'gt' => [false, false, true],
            'gte' => [false, false, true],
            'lt' => [false, false, true],
            'lte' => [false, false, true],
            'in' => [true, false, false],
            'nin' => [true, false, false],
            'contains' => [false, true, false],
            'starts_with' => [false, true, false],
            'ends_with' => [false, true, false],
            'exists' => [false, false, false],
        ], $kinds);
    }
}
