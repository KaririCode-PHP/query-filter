<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Exception;

use KaririCode\Contract\Exception\Configuration;
use KaririCode\Contract\Exception\Validation;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\ExtensionMissingException;
use KaririCode\QueryFilter\Exception\FilterTooDeepException;
use KaririCode\QueryFilter\Exception\InvalidPageException;
use KaririCode\QueryFilter\Exception\InvalidPolicyException;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\InvalidSortException;
use KaririCode\QueryFilter\Exception\InvalidValueException;
use KaririCode\QueryFilter\Exception\ListTooLongException;
use KaririCode\QueryFilter\Exception\MalformedFilterException;
use KaririCode\QueryFilter\Exception\OperatorNotAllowedException;
use KaririCode\QueryFilter\Exception\PolicyException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use KaririCode\QueryFilter\Exception\QueryFilterException;
use KaririCode\QueryFilter\Exception\TextTooLongException;
use KaririCode\QueryFilter\Exception\TooManyConditionsException;
use KaririCode\QueryFilter\Exception\UnknownFieldException;
use KaririCode\QueryFilter\Exception\UnsupportedQueryException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(QueryFilterCode::class)]
#[CoversClass(MalformedFilterException::class)]
#[CoversClass(UnknownFieldException::class)]
#[CoversClass(OperatorNotAllowedException::class)]
#[CoversClass(InvalidValueException::class)]
#[CoversClass(TooManyConditionsException::class)]
#[CoversClass(FilterTooDeepException::class)]
#[CoversClass(ListTooLongException::class)]
#[CoversClass(TextTooLongException::class)]
#[CoversClass(InvalidSortException::class)]
#[CoversClass(InvalidPageException::class)]
#[CoversClass(InvalidPolicyException::class)]
#[CoversClass(ExtensionMissingException::class)]
#[CoversClass(UnsupportedQueryException::class)]
final class ExceptionsTest extends TestCase
{
    /** @return iterable<string, array{QueryFilterException, QueryFilterCode, class-string, class-string}> */
    public static function failures(): iterable
    {
        yield 'malformed filter' => [MalformedFilterException::notAnObject(), QueryFilterCode::InvalidInput, Validation::class, InvalidQueryException::class];
        yield 'unknown field' => [UnknownFieldException::notInPolicy('password'), QueryFilterCode::UnknownField, Validation::class, InvalidQueryException::class];
        yield 'operator not allowed' => [OperatorNotAllowedException::forField('total', 'like'), QueryFilterCode::OperatorNotAllowed, Validation::class, InvalidQueryException::class];
        yield 'invalid value' => [InvalidValueException::notOfType('total', FieldType::Number, Operator::Gte), QueryFilterCode::InvalidValue, Validation::class, InvalidQueryException::class];
        yield 'too many conditions' => [TooManyConditionsException::aboveLimit(20), QueryFilterCode::TooManyConditions, Validation::class, InvalidQueryException::class];
        yield 'too deep' => [FilterTooDeepException::aboveLimit(2), QueryFilterCode::TooDeep, Validation::class, InvalidQueryException::class];
        yield 'list too long' => [ListTooLongException::aboveLimit('id', 100), QueryFilterCode::ListTooLong, Validation::class, InvalidQueryException::class];
        yield 'text too long' => [TextTooLongException::aboveLimit('name', 256), QueryFilterCode::TextTooLong, Validation::class, InvalidQueryException::class];
        yield 'invalid sort' => [InvalidSortException::malformed(), QueryFilterCode::InvalidSort, Validation::class, InvalidQueryException::class];
        yield 'invalid page' => [InvalidPageException::unknownMember(), QueryFilterCode::InvalidPage, Validation::class, InvalidQueryException::class];
        yield 'invalid policy' => [InvalidPolicyException::noFields(), QueryFilterCode::InvalidPolicy, Configuration::class, PolicyException::class];
        yield 'extension missing' => [ExtensionMissingException::mongodbForDates(), QueryFilterCode::ExtensionMissing, Configuration::class, PolicyException::class];
        yield 'unsupported query' => [UnsupportedQueryException::foreignNode(), QueryFilterCode::UnsupportedQuery, Configuration::class, QueryFilterException::class];
    }

    /**
     * @param class-string $family
     * @param class-string $catch  the 2.x name a catch keeps using
     */
    #[Test]
    #[DataProvider('failures')]
    public function eachCodeHasItsClassFamilyAndCatch(QueryFilterException $error, QueryFilterCode $code, string $family, string $catch): void
    {
        self::assertSame($code, $error->errorCode);
        self::assertInstanceOf($family, $error);
        self::assertInstanceOf($catch, $error);
        self::assertStringStartsWith(sprintf('[QF_%d] ', $code->value), $error->getMessage());
    }

    #[Test]
    public function everyCodeHasItsClassAndSitsInTheQfBlock(): void
    {
        $used = array_map(static fn(array $row): QueryFilterCode => $row[1], iterator_to_array(self::failures()));

        self::assertEqualsCanonicalizing(QueryFilterCode::cases(), array_values($used), 'one class per code, no orphan codes');
        self::assertSame(['QF', 4300, 4399], [QueryFilterCode::prefix(), QueryFilterCode::block()->first, QueryFilterCode::block()->last]);
    }

    /** @return iterable<string, array{string}> */
    public static function inputs(): iterable
    {
        yield 'markup' => ['<script>alert(1)</script>'];
        yield 'a quote' => ['a"b'];
        yield 'a new line' => ["status\nInjected: yes"];
        yield 'a long name' => [str_repeat('a', 65)];
        yield 'a dollar operator' => ['$where'];
    }

    /** What the client sent is typed data, never part of a message, so nothing of the input reaches a log or a response through one (E-047). */
    #[Test]
    #[DataProvider('inputs')]
    public function aMessageNeverRepeatsWhatTheClientSent(string $input): void
    {
        $unknown = UnknownFieldException::notInPolicy($input);
        $operator = OperatorNotAllowedException::forField('total', $input);
        $sort = InvalidSortException::unknownField($input);

        self::assertSame('[QF_4301] The filter names a field it does not take.', $unknown->getMessage());
        self::assertSame('[QF_4302] The field "total" does not take this operator.', $operator->getMessage());
        self::assertSame('[QF_4308] The sort names a field the policy does not have.', $sort->getMessage());
        self::assertSame([$input, $input, $input], [$unknown->field, $operator->operator, $sort->field]);
    }

    /** @return iterable<string, array{FieldType, Operator, string}> */
    public static function expectations(): iterable
    {
        yield 'a text' => [FieldType::Text, Operator::Eq, 'a text'];
        yield 'an integer' => [FieldType::Integer, Operator::Gt, 'an integer'];
        yield 'a number' => [FieldType::Number, Operator::Lte, 'a number'];
        yield 'a boolean' => [FieldType::Boolean, Operator::Eq, 'true or false'];
        yield 'a moment' => [FieldType::DateTime, Operator::Lt, 'a date and time (RFC 3339, to the millisecond)'];
        yield 'exists on a moment' => [FieldType::DateTime, Operator::Exists, 'true or false'];
        yield 'a list of moments' => [FieldType::DateTime, Operator::In, 'a list of one or more values, each a date and time (RFC 3339, to the millisecond)'];
        yield 'a list of booleans' => [FieldType::Boolean, Operator::Nin, 'a list of one or more values, each true or false'];
    }

    #[Test]
    #[DataProvider('expectations')]
    public function aValueOfTheWrongTypeSaysWhatTheFieldAndOperatorTake(FieldType $type, Operator $operator, string $expected): void
    {
        $error = InvalidValueException::notOfType('f', $type, $operator);

        self::assertSame("[QF_4303] The value for \"f\" must be {$expected}.", $error->getMessage());
        self::assertSame(['f', $type, $operator], [$error->field, $error->type, $error->operator]);
    }

    #[Test]
    public function aGroupNamesItsLogicalOperator(): void
    {
        self::assertSame('[QF_4300] The "or" group holds a list of filters.', MalformedFilterException::groupNotAList(Logical::Or)->getMessage());
        self::assertSame(Logical::Or, UnsupportedQueryException::groupWithoutNodes(Logical::Or)->group);
    }
}
