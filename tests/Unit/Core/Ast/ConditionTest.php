<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Ast;

use DateTimeImmutable;
use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Condition::class)]
#[CoversClass(InvalidQueryException::class)]
final class ConditionTest extends TestCase
{
    /** @return iterable<string, array{FieldType, Operator, string|int|float|bool|DateTimeImmutable|list<string|int|float|DateTimeImmutable>}> */
    public static function fits(): iterable
    {
        $moment = new DateTimeImmutable('2026-05-01T10:00:00Z');

        yield 'a text' => [FieldType::Text, Operator::Eq, 'paid'];
        yield 'an empty text' => [FieldType::Text, Operator::Contains, ''];
        yield 'an integer' => [FieldType::Integer, Operator::Gte, 18];
        yield 'an integer as a number' => [FieldType::Number, Operator::Lt, 10];
        yield 'a float' => [FieldType::Number, Operator::Lt, 9.5];
        yield 'a boolean' => [FieldType::Boolean, Operator::Eq, false];
        yield 'a moment' => [FieldType::DateTime, Operator::Gt, $moment];
        yield 'exists on any type' => [FieldType::Integer, Operator::Exists, true];
        yield 'a list of texts' => [FieldType::Text, Operator::In, ['paid', 'open']];
        yield 'a list of moments' => [FieldType::DateTime, Operator::Nin, [$moment]];
    }

    /** @param string|int|float|bool|DateTimeImmutable|list<string|int|float|DateTimeImmutable> $value */
    #[Test]
    #[DataProvider('fits')]
    public function aValueOfTheFieldsTypeIsKept(FieldType $type, Operator $operator, string|int|float|bool|DateTimeImmutable|array $value): void
    {
        $condition = new Condition(new Field('f', $type), $operator, $value);

        self::assertSame(is_array($value) ? $value : [$value], $condition->values);
        self::assertSame($operator, $condition->operator);
        self::assertSame('f', $condition->field->name);
    }

    /** @return iterable<string, array{FieldType, Operator, mixed, string}> */
    public static function misfits(): iterable
    {
        yield 'a number for a text' => [FieldType::Text, Operator::Eq, 1, 'a text'];
        yield 'a text for an integer' => [FieldType::Integer, Operator::Eq, '1', 'an integer'];
        yield 'a float for an integer' => [FieldType::Integer, Operator::Eq, 1.0, 'an integer'];
        yield 'infinity for a number' => [FieldType::Number, Operator::Eq, INF, 'a number'];
        yield 'not a number' => [FieldType::Number, Operator::Eq, NAN, 'a number'];
        yield 'a boolean for a number' => [FieldType::Number, Operator::Eq, true, 'a number'];
        yield 'a text for a boolean' => [FieldType::Boolean, Operator::Eq, 'true', 'true or false'];
        yield 'a text for a moment' => [FieldType::DateTime, Operator::Eq, '2026-05-01', 'a date and time (RFC 3339, to the millisecond)'];
        yield 'a text for exists' => [FieldType::Text, Operator::Exists, 'yes', 'true or false'];
        yield 'one value for in' => [FieldType::Text, Operator::In, 'paid', 'a list of one or more values, each a text'];
        yield 'a list for eq' => [FieldType::Text, Operator::Eq, ['paid'], 'a text'];
        yield 'an empty list' => [FieldType::Integer, Operator::In, [], 'a list of one or more values, each an integer'];
        yield 'a list with keys' => [FieldType::Integer, Operator::In, ['a' => 1], 'a list of one or more values, each an integer'];
        yield 'a list with a misfit' => [FieldType::Integer, Operator::Nin, [1, '2'], 'a list of one or more values, each an integer'];
        yield 'a boolean in a list' => [FieldType::Boolean, Operator::Eq, [true], 'true or false'];
    }

    #[Test]
    #[DataProvider('misfits')]
    public function aValueNotOfTheFieldsTypeIsAClientError(FieldType $type, Operator $operator, mixed $value, string $expected): void
    {
        try {
            // @phpstan-ignore argument.type (a value from outside the types is the point)
            new Condition(new Field('f', $type), $operator, $value);
            self::fail('an InvalidQueryException was expected');
        } catch (InvalidQueryException $error) {
            self::assertSame(QueryFilterCode::InvalidValue, $error->errorCode);
            self::assertSame("[QF_4303] The value for \"f\" must be {$expected}.", $error->getMessage());
        }
    }

    #[Test]
    public function anOperatorTheFieldDoesNotTakeIsAClientError(): void
    {
        $field = new Field('status', FieldType::Text, operators: [Operator::Eq]);

        try {
            new Condition($field, Operator::Contains, 'a');
            self::fail('an InvalidQueryException was expected');
        } catch (InvalidQueryException $error) {
            self::assertSame(QueryFilterCode::OperatorNotAllowed, $error->errorCode);
            self::assertSame('[QF_4302] The field "status" does not take "contains".', $error->getMessage());
        }
    }

    #[Test]
    public function theExpectedValueIsSaidPerTypeAndOperator(): void
    {
        self::assertSame('a number', Condition::expected(FieldType::Number, Operator::Gt));
        self::assertSame('true or false', Condition::expected(FieldType::DateTime, Operator::Exists));
        self::assertSame('a list of one or more values, each a date and time (RFC 3339, to the millisecond)', Condition::expected(FieldType::DateTime, Operator::In));
        self::assertSame('a list of one or more values, each true or false', Condition::expected(FieldType::Boolean, Operator::Nin));
    }
}
