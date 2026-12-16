<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Exception;

use KaririCode\Exception\ConfigurationException;
use KaririCode\Exception\ValidationException;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\PolicyException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use KaririCode\QueryFilter\Exception\QueryFilterException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(InvalidQueryException::class)]
#[CoversClass(PolicyException::class)]
#[CoversClass(QueryFilterCode::class)]
final class ExceptionsTest extends TestCase
{
    /** @return iterable<string, array{QueryFilterException, QueryFilterCode, string}> */
    public static function failures(): iterable
    {
        yield 'invalid input' => [InvalidQueryException::invalidInput('filter', 'must be an object'), QueryFilterCode::InvalidInput, 'The filter parameter must be an object.'];
        yield 'unknown field' => [InvalidQueryException::unknownField('a.b_c'), QueryFilterCode::UnknownField, 'The filter names "a.b_c", which is not a field the filter takes.'];
        yield 'operator not allowed' => [InvalidQueryException::operatorNotAllowed('total', 'starts_with'), QueryFilterCode::OperatorNotAllowed, 'The field "total" does not take "starts_with".'];
        yield 'invalid value' => [InvalidQueryException::invalidValue('total', 'a number'), QueryFilterCode::InvalidValue, 'The value for "total" must be a number.'];
        yield 'too many conditions' => [InvalidQueryException::tooManyConditions(20), QueryFilterCode::TooManyConditions, 'The filter holds more than 20 conditions.'];
        yield 'too deep' => [InvalidQueryException::tooDeep(2), QueryFilterCode::TooDeep, 'The filter nests "and" and "or" groups more than 2 levels deep.'];
        yield 'list too long' => [InvalidQueryException::listTooLong('id', 100), QueryFilterCode::ListTooLong, 'The list for "id" holds more than 100 values.'];
        yield 'text too long' => [InvalidQueryException::textTooLong('name', 256), QueryFilterCode::TextTooLong, 'The value for "name" is longer than 256 characters.'];
        yield 'invalid sort' => [InvalidQueryException::invalidSort('names each field once'), QueryFilterCode::InvalidSort, 'The sort names each field once.'];
        yield 'invalid page' => [InvalidQueryException::invalidPage('size must be at most 100'), QueryFilterCode::InvalidPage, 'The page size must be at most 100.'];
        yield 'invalid policy' => [PolicyException::invalidPolicy('limits', 'sets every limit to 1 or more'), QueryFilterCode::InvalidPolicy, 'The policy setting "limits" sets every limit to 1 or more.'];
        yield 'extension missing' => [PolicyException::extensionMissing('mongodb', 'dates'), QueryFilterCode::ExtensionMissing, 'The mongodb extension is needed for dates, and it is not loaded.'];
    }

    #[Test]
    #[DataProvider('failures')]
    public function eachFailureCarriesItsCodeAndSaysWhatToFix(QueryFilterException $error, QueryFilterCode $code, string $message): void
    {
        self::assertSame($code, $error->errorCode);
        self::assertSame(sprintf('[QF_%d] %s', $code->value, $message), $error->getMessage());
    }

    #[Test]
    public function aClientMistakeIsAValidationErrorAndAPolicyMistakeAConfigurationError(): void
    {
        self::assertInstanceOf(ValidationException::class, InvalidQueryException::invalidSort('x'));
        self::assertInstanceOf(ConfigurationException::class, PolicyException::invalidPolicy('fields', 'x'));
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

    /** A message repeats a name the client sent only when it is a plain name: nothing else of the input reaches a log or a response. */
    #[Test]
    #[DataProvider('inputs')]
    public function aMessageNeverRepeatsInputThatIsNotAPlainName(string $input): void
    {
        self::assertSame('[QF_4301] The filter names a name, which is not a field the filter takes.', InvalidQueryException::unknownField($input)->getMessage());
        self::assertSame('[QF_4302] The field "total" does not take an operator.', InvalidQueryException::operatorNotAllowed('total', $input)->getMessage());
    }

    #[Test]
    public function anOperatorNameIsRepeatedUpToThirtyTwoLetters(): void
    {
        self::assertSame('[QF_4302] The field "total" does not take "' . str_repeat('a', 32) . '".', InvalidQueryException::operatorNotAllowed('total', str_repeat('a', 32))->getMessage());
        self::assertSame('[QF_4302] The field "total" does not take an operator.', InvalidQueryException::operatorNotAllowed('total', 'Eq')->getMessage());
    }
}
