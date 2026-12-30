<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Ast;

use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\Group;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group as TestGroup;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Group::class)]
final class GroupTest extends TestCase
{
    #[Test]
    public function aGroupJoinsItsChildren(): void
    {
        $paid = new Condition(new Field('status', FieldType::Text), Operator::Eq, 'paid');
        $group = new Group(Logical::Or, [$paid, new Group(Logical::And, [$paid])]);

        self::assertSame(Logical::Or, $group->logical);
        self::assertCount(2, $group->children);
        self::assertSame($paid, $group->children[0]);
    }

    #[Test]
    #[TestGroup('fail-closed')]
    public function aGroupHoldsAListOfOneOrMoreNodes(): void
    {
        $paid = new Condition(new Field('status', FieldType::Text), Operator::Eq, 'paid');

        foreach ([[], ['a' => $paid], [$paid, 'paid']] as $children) {
            try {
                // @phpstan-ignore argument.type (children from outside the types are the point)
                new Group(Logical::Or, $children);
                self::fail('an UnsupportedQueryException was expected');
            } catch (UnsupportedQueryException $error) {
                self::assertSame(QueryFilterCode::UnsupportedQuery, $error->errorCode);
                self::assertSame('[QF_4372] The "or" group holds a list of one or more Condition or Group nodes.', $error->getMessage());
            }
        }
    }
}
