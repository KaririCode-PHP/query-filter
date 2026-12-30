<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Policy;

use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Exception\InvalidPolicyException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use KaririCode\QueryFilter\Exception\UnknownFieldException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(FilterPolicy::class)]
#[CoversClass(InvalidPolicyException::class)]
#[CoversClass(UnknownFieldException::class)]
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
    #[Group('fail-closed')]
    public function aFieldThePolicyDoesNotHaveIsAClientError(): void
    {
        $policy = new FilterPolicy([new Field('status', FieldType::Text)]);

        try {
            $policy->field('password');
            self::fail('an UnknownFieldException was expected');
        } catch (UnknownFieldException $error) {
            self::assertSame(QueryFilterCode::UnknownField, $error->errorCode);
            self::assertSame('[QF_4301] The filter names a field it does not take.', $error->getMessage());
            self::assertSame('password', $error->field);
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function aPolicyHoldsAtLeastOneField(): void
    {
        $this->expectExceptionObject(InvalidPolicyException::noFields());

        new FilterPolicy([]);
    }

    #[Test]
    #[Group('fail-closed')]
    public function aNameGivenTwiceOrSomethingElseThanAFieldIsRefused(): void
    {
        foreach ([[new Field('status', FieldType::Text), new Field('status', FieldType::Integer)], ['status']] as $fields) {
            try {
                // @phpstan-ignore argument.type (a policy is often built from configuration: the check is the point)
                new FilterPolicy($fields);
                self::fail('an InvalidPolicyException was expected');
            } catch (InvalidPolicyException $error) {
                self::assertSame('[QF_4370] The fields of a policy are a list of Field, each name once.', $error->getMessage());
            }
        }
    }

    #[Test]
    #[Group('fail-closed')]
    public function theDefaultSortUsesSortableFieldsOfThePolicyWithinTheLimit(): void
    {
        $total = new Field('total', FieldType::Number, sortable: true);
        $other = new Field('total', FieldType::Number, sortable: true);
        $id = new Field('id', FieldType::Integer, sortable: true);
        $tooLong = '[QF_4370] The default sort is a list of at most maxSorts sorts.';
        $notOfPolicy = '[QF_4370] The default sort sorts by sortable fields of the policy.';
        $cases = [
            'a field of another policy' => [[$other], $notOfPolicy],
            'more sorts than the limit' => [[$total, $id], $tooLong],
            'not a sort' => [['total'], $notOfPolicy],
            'not a list' => [['first' => $total], $tooLong],
        ];

        foreach ($cases as $case => [$sorts, $message]) {
            $defaultSort = array_map(static fn(mixed $field): mixed => $field instanceof Field ? new Sort($field) : $field, $sorts);

            try {
                // @phpstan-ignore argument.type
                new FilterPolicy([$total, $id], limits: new Limits(maxSorts: 1), defaultSort: $defaultSort);
                self::fail($case);
            } catch (InvalidPolicyException $error) {
                self::assertSame($message, $error->getMessage(), $case);
            }
        }

        self::assertCount(1, (new FilterPolicy([$total, $id], limits: new Limits(maxSorts: 1), defaultSort: [new Sort($id)]))->defaultSort);
    }
}
