<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Ast;

use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Exception\InvalidSortException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Sort::class)]
final class SortTest extends TestCase
{
    #[Test]
    public function aSortIsAscendingUnlessToldOtherwise(): void
    {
        $field = new Field('total', FieldType::Number, sortable: true);

        self::assertSame(Direction::Asc, (new Sort($field))->direction);
        self::assertSame(Direction::Desc, (new Sort($field, Direction::Desc))->direction);
        self::assertSame(['asc', 'desc'], array_map(static fn(Direction $direction): string => $direction->value, Direction::cases()));
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFieldThatIsNotSortableCannotBeSorted(): void
    {
        $this->expectExceptionObject(InvalidSortException::notSortable('note'));

        new Sort(new Field('note', FieldType::Text));
    }
}
