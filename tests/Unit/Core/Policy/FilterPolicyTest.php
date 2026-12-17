<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Policy;

use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\PolicyException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(FilterPolicy::class)]
#[CoversClass(PolicyException::class)]
final class FilterPolicyTest extends TestCase
{
    #[Test]
    public function thePolicyKnowsItsFieldsByName(): void
    {
        $status = new Field('status', FieldType::Text);
        $total = new Field('total', FieldType::Number, sortable: true);
        $policy = new FilterPolicy([$status, $total], defaultSort: [new Sort($total, Direction::Desc)]);

        self::assertSame(['status' => $status, 'total' => $total], $policy->fields);
        self::assertSame($total, $policy->field('total'));
        self::assertSame(20, $policy->limits->maxConditions);
        self::assertSame($total, $policy->defaultSort[0]->field);
    }

    #[Test]
    public function aFieldThePolicyDoesNotHaveIsAClientError(): void
    {
        $policy = new FilterPolicy([new Field('status', FieldType::Text)]);

        try {
            $policy->field('password');
            self::fail('an InvalidQueryException was expected');
        } catch (InvalidQueryException $error) {
            self::assertSame(QueryFilterCode::UnknownField, $error->errorCode);
            self::assertSame('[QF_4301] The filter names "password", which is not a field the filter takes.', $error->getMessage());
        }
    }

    #[Test]
    public function aPolicyHoldsAtLeastOneField(): void
    {
        $this->expectExceptionObject(PolicyException::invalidPolicy('fields', 'holds at least one field'));

        new FilterPolicy([]);
    }

    #[Test]
    public function aNameGivenTwiceOrSomethingElseThanAFieldIsRefused(): void
    {
        foreach ([[new Field('status', FieldType::Text), new Field('status', FieldType::Integer)], ['status']] as $fields) {
            try {
                // @phpstan-ignore argument.type (a policy is often built from configuration: the check is the point)
                new FilterPolicy($fields);
                self::fail('a PolicyException was expected');
            } catch (PolicyException $error) {
                self::assertSame('[QF_4370] The policy setting "fields" is a list of Field, each name once.', $error->getMessage());
            }
        }
    }

    #[Test]
    public function theDefaultSortUsesSortableFieldsOfThePolicyWithinTheLimit(): void
    {
        $total = new Field('total', FieldType::Number, sortable: true);
        $other = new Field('total', FieldType::Number, sortable: true);
        $id = new Field('id', FieldType::Integer, sortable: true);
        $cases = [
            'a field of another policy' => [$other],
            'more sorts than the limit' => [$total, $id],
            'not a sort' => ['total'],
            'not a list' => ['first' => $total],
        ];

        foreach ($cases as $case => $sorts) {
            $defaultSort = array_map(static fn(mixed $field): mixed => $field instanceof Field ? new Sort($field) : $field, $sorts);

            try {
                // @phpstan-ignore argument.type
                new FilterPolicy([$total, $id], limits: new Limits(maxSorts: 1), defaultSort: $defaultSort);
                self::fail($case);
            } catch (PolicyException $error) {
                self::assertStringStartsWith('[QF_4370] The policy setting "defaultSort" ', $error->getMessage(), $case);
            }
        }

        self::assertCount(1, (new FilterPolicy([$total, $id], limits: new Limits(maxSorts: 1), defaultSort: [new Sort($id)]))->defaultSort);
    }
}
