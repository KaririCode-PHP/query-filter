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
use KaririCode\QueryFilter\Exception\InvalidSortException;
use KaririCode\QueryFilter\Exception\InvalidValueException;
use KaririCode\QueryFilter\Exception\ListTooLongException;
use KaririCode\QueryFilter\Exception\MalformedFilterException;
use KaririCode\QueryFilter\Exception\OperatorNotAllowedException;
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
use ReflectionProperty;

/**
 * Each named constructor of each final exception: its code, its family,
 * its message and its typed data (KaririCode Specification 4.12.0 §8.4,
 * ADR-006). A message states the rule and repeats no value it was given
 * (E-047).
 */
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
#[CoversClass(QueryFilterCode::class)]
final class NamedConstructorsTest extends TestCase
{
    /** @return iterable<string, array{\Closure(): QueryFilterException, QueryFilterCode, class-string, string, array<string, mixed>}> */
    public static function constructors(): iterable
    {
        yield 'MalformedFilterException::notAnObject' => [static fn(): QueryFilterException => MalformedFilterException::notAnObject(), QueryFilterCode::InvalidInput, Validation::class, '[QF_4300] A filter is an object of fields and "and" or "or" groups.', []];
        yield 'MalformedFilterException::groupNotAList' => [static fn(): QueryFilterException => MalformedFilterException::groupNotAList(group: Logical::Or), QueryFilterCode::InvalidInput, Validation::class, '[QF_4300] The "or" group holds a list of filters.', ['group' => Logical::Or]];
        yield 'MalformedFilterException::emptyGroup' => [static fn(): QueryFilterException => MalformedFilterException::emptyGroup(group: Logical::Or), QueryFilterCode::InvalidInput, Validation::class, '[QF_4300] The "or" group holds at least one filter that is not empty.', ['group' => Logical::Or]];
        yield 'MalformedFilterException::fieldWithoutValue' => [static fn(): QueryFilterException => MalformedFilterException::fieldWithoutValue(field: 'total'), QueryFilterCode::InvalidInput, Validation::class, '[QF_4300] The field "total" takes a value or an object of operators.', ['field' => 'total']];
        yield 'UnknownFieldException::notInPolicy' => [static fn(): QueryFilterException => UnknownFieldException::notInPolicy(field: 'total'), QueryFilterCode::UnknownField, Validation::class, '[QF_4301] The filter names a field it does not take.', ['field' => 'total']];
        yield 'OperatorNotAllowedException::forField' => [static fn(): QueryFilterException => OperatorNotAllowedException::forField(field: 'total', operator: 'like'), QueryFilterCode::OperatorNotAllowed, Validation::class, '[QF_4302] The field "total" does not take this operator.', ['field' => 'total', 'operator' => 'like']];
        yield 'InvalidValueException::notOfType' => [static fn(): QueryFilterException => InvalidValueException::notOfType(field: 'total', type: FieldType::Number, operator: Operator::Gte), QueryFilterCode::InvalidValue, Validation::class, '[QF_4303] The value for "total" must be a number.', ['field' => 'total', 'type' => FieldType::Number, 'operator' => Operator::Gte]];
        yield 'TooManyConditionsException::aboveLimit' => [static fn(): QueryFilterException => TooManyConditionsException::aboveLimit(limit: 20), QueryFilterCode::TooManyConditions, Validation::class, '[QF_4304] The filter holds more than 20 conditions.', ['limit' => 20]];
        yield 'FilterTooDeepException::aboveLimit' => [static fn(): QueryFilterException => FilterTooDeepException::aboveLimit(limit: 20), QueryFilterCode::TooDeep, Validation::class, '[QF_4305] The filter nests "and" and "or" groups more than 20 levels deep.', ['limit' => 20]];
        yield 'ListTooLongException::aboveLimit' => [static fn(): QueryFilterException => ListTooLongException::aboveLimit(field: 'total', limit: 20), QueryFilterCode::ListTooLong, Validation::class, '[QF_4306] The list for "total" holds more than 20 values.', ['field' => 'total', 'limit' => 20]];
        yield 'TextTooLongException::aboveLimit' => [static fn(): QueryFilterException => TextTooLongException::aboveLimit(field: 'total', limit: 20), QueryFilterCode::TextTooLong, Validation::class, '[QF_4307] The value for "total" is longer than 20 characters.', ['field' => 'total', 'limit' => 20]];
        yield 'InvalidSortException::malformed' => [static fn(): QueryFilterException => InvalidSortException::malformed(), QueryFilterCode::InvalidSort, Validation::class, '[QF_4308] The sort is one or more field names, separated by commas.', []];
        yield 'InvalidSortException::aboveLimit' => [static fn(): QueryFilterException => InvalidSortException::aboveLimit(limit: 20), QueryFilterCode::InvalidSort, Validation::class, '[QF_4308] The sort holds more than 20 fields.', ['limit' => 20]];
        yield 'InvalidSortException::unknownField' => [static fn(): QueryFilterException => InvalidSortException::unknownField(field: 'total'), QueryFilterCode::InvalidSort, Validation::class, '[QF_4308] The sort names a field the policy does not have.', ['field' => 'total']];
        yield 'InvalidSortException::notSortable' => [static fn(): QueryFilterException => InvalidSortException::notSortable(field: 'total'), QueryFilterCode::InvalidSort, Validation::class, '[QF_4308] The field "total" cannot be sorted.', ['field' => 'total']];
        yield 'InvalidSortException::fieldTwice' => [static fn(): QueryFilterException => InvalidSortException::fieldTwice(field: 'total'), QueryFilterCode::InvalidSort, Validation::class, '[QF_4308] The sort names the field "total" twice.', ['field' => 'total']];
        yield 'InvalidPageException::unknownMember' => [static fn(): QueryFilterException => InvalidPageException::unknownMember(), QueryFilterCode::InvalidPage, Validation::class, '[QF_4309] The page takes only page[number] and page[size].', []];
        yield 'InvalidPageException::numberNotCount' => [static fn(): QueryFilterException => InvalidPageException::numberNotCount(), QueryFilterCode::InvalidPage, Validation::class, '[QF_4309] The page number is a whole number from 1.', []];
        yield 'InvalidPageException::sizeNotCount' => [static fn(): QueryFilterException => InvalidPageException::sizeNotCount(), QueryFilterCode::InvalidPage, Validation::class, '[QF_4309] The page size is a whole number from 1.', []];
        yield 'InvalidPageException::sizeAboveLimit' => [static fn(): QueryFilterException => InvalidPageException::sizeAboveLimit(limit: 20), QueryFilterCode::InvalidPage, Validation::class, '[QF_4309] The page size is at most 20.', ['limit' => 20]];
        yield 'InvalidPageException::beyondWindow' => [static fn(): QueryFilterException => InvalidPageException::beyondWindow(limit: 20), QueryFilterCode::InvalidPage, Validation::class, '[QF_4309] The page ends within the first 20 results.', ['limit' => 20]];
        yield 'InvalidPolicyException::noFields' => [static fn(): QueryFilterException => InvalidPolicyException::noFields(), QueryFilterCode::InvalidPolicy, Configuration::class, '[QF_4370] A policy holds at least one field.', []];
        yield 'InvalidPolicyException::notAFieldList' => [static fn(): QueryFilterException => InvalidPolicyException::notAFieldList(), QueryFilterCode::InvalidPolicy, Configuration::class, '[QF_4370] The fields of a policy are a list of Field, each name once.', []];
        yield 'InvalidPolicyException::malformedName' => [static fn(): QueryFilterException => InvalidPolicyException::malformedName(name: 'total'), QueryFilterCode::InvalidPolicy, Configuration::class, '[QF_4370] The field or target name "total" is not one to four dot-separated identifiers of letters, digits and "_".', ['name' => 'total']];
        yield 'InvalidPolicyException::operatorsNotOfType' => [static fn(): QueryFilterException => InvalidPolicyException::operatorsNotOfType(name: 'total'), QueryFilterCode::InvalidPolicy, Configuration::class, '[QF_4370] The field "total" lists operators its type takes, each once.', ['name' => 'total']];
        yield 'InvalidPolicyException::fieldWithoutUse' => [static fn(): QueryFilterException => InvalidPolicyException::fieldWithoutUse(name: 'total'), QueryFilterCode::InvalidPolicy, Configuration::class, '[QF_4370] The field "total" takes at least one operator, or is sortable.', ['name' => 'total']];
        yield 'InvalidPolicyException::defaultSortTooLong' => [static fn(): QueryFilterException => InvalidPolicyException::defaultSortTooLong(), QueryFilterCode::InvalidPolicy, Configuration::class, '[QF_4370] The default sort is a list of at most maxSorts sorts.', []];
        yield 'InvalidPolicyException::defaultSortNotOfPolicy' => [static fn(): QueryFilterException => InvalidPolicyException::defaultSortNotOfPolicy(), QueryFilterCode::InvalidPolicy, Configuration::class, '[QF_4370] The default sort sorts by sortable fields of the policy.', []];
        yield 'InvalidPolicyException::limitBelowOne' => [static fn(): QueryFilterException => InvalidPolicyException::limitBelowOne(), QueryFilterCode::InvalidPolicy, Configuration::class, '[QF_4370] Every limit is 1 or more.', []];
        yield 'InvalidPolicyException::limitsOutOfOrder' => [static fn(): QueryFilterException => InvalidPolicyException::limitsOutOfOrder(), QueryFilterCode::InvalidPolicy, Configuration::class, '[QF_4370] The default page size is at most the largest, and the largest at most the window.', []];
        yield 'ExtensionMissingException::mongodbForDates' => [static fn(): QueryFilterException => ExtensionMissingException::mongodbForDates(), QueryFilterCode::ExtensionMissing, Configuration::class, '[QF_4371] The mongodb extension is needed for dates in a MongoDB filter, and it is not loaded.', []];
        yield 'UnsupportedQueryException::foreignNode' => [static fn(): QueryFilterException => UnsupportedQueryException::foreignNode(), QueryFilterCode::UnsupportedQuery, Configuration::class, '[QF_4372] A compiler takes filters built of Condition and Group nodes.', []];
        yield 'UnsupportedQueryException::groupWithoutNodes' => [static fn(): QueryFilterException => UnsupportedQueryException::groupWithoutNodes(group: Logical::Or), QueryFilterCode::UnsupportedQuery, Configuration::class, '[QF_4372] The "or" group holds a list of one or more Condition or Group nodes.', ['group' => Logical::Or]];
        yield 'UnsupportedQueryException::sortsNotAList' => [static fn(): QueryFilterException => UnsupportedQueryException::sortsNotAList(), QueryFilterCode::UnsupportedQuery, Configuration::class, '[QF_4372] The sorts of a query are a list of Sort.', []];
        yield 'UnsupportedQueryException::pageOutOfRange' => [static fn(): QueryFilterException => UnsupportedQueryException::pageOutOfRange(), QueryFilterCode::UnsupportedQuery, Configuration::class, '[QF_4372] A page number and size are 1 or more, and the offset fits in an int.', []];
        yield 'UnsupportedQueryException::invalidSeekBoundary' => [static fn(): QueryFilterException => UnsupportedQueryException::invalidSeekBoundary(), QueryFilterCode::UnsupportedQuery, Configuration::class, '[QF_4372] A seek boundary holds a non-empty list of integer keys, one for each sort.', []];
        yield 'UnsupportedQueryException::invalidSeekSize' => [static fn(): QueryFilterException => UnsupportedQueryException::invalidSeekSize(), QueryFilterCode::UnsupportedQuery, Configuration::class, '[QF_4372] A seek page size is positive and leaves room for a continuation probe.', []];
        yield 'UnsupportedQueryException::invalidSeekSorts' => [static fn(): QueryFilterException => UnsupportedQueryException::invalidSeekSorts(), QueryFilterCode::UnsupportedQuery, Configuration::class, '[QF_4372] A seek sorts on integer fields with distinct targets and ends with its unique key.', []];
        yield 'UnsupportedQueryException::seekBeyondLimits' => [static fn(): QueryFilterException => UnsupportedQueryException::seekBeyondLimits(), QueryFilterCode::UnsupportedQuery, Configuration::class, '[QF_4372] A seek starts at the first page, and its sorts, page size and probe row stay within the limits.', []];
        yield 'UnsupportedQueryException::invalidSeekRows' => [static fn(): QueryFilterException => UnsupportedQueryException::invalidSeekRows(), QueryFilterCode::UnsupportedQuery, Configuration::class, '[QF_4372] A seek result is a list of at most the page size and one probe row.', []];
    }

    /**
     * @param \Closure(): QueryFilterException $build
     * @param class-string $family
     * @param array<string, mixed> $data
     */
    #[Test]
    #[DataProvider('constructors')]
    public function eachNamedConstructorCarriesItsCodeFamilyMessageAndData(\Closure $build, QueryFilterCode $code, string $family, string $message, array $data): void
    {
        $exception = $build();

        self::assertInstanceOf($family, $exception);
        self::assertSame($code, $exception->errorCode);
        self::assertSame($code->value, $exception->getCode());
        self::assertSame($message, $exception->getMessage());

        foreach ($data as $property => $value) {
            self::assertSame($value, (new ReflectionProperty($exception, $property))->getValue($exception), $property);
        }
    }
}
