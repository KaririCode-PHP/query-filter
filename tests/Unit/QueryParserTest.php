<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit;

use DateTimeImmutable;
use KaririCode\QueryFilter\Core\Ast\Condition;
use KaririCode\QueryFilter\Core\Ast\Group;
use KaririCode\QueryFilter\Core\Ast\Node;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Parser\Filters;
use KaririCode\QueryFilter\Core\Parser\Values;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Core\Policy\Limits;
use KaririCode\QueryFilter\Enum\Direction;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Logical;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\FilterTooDeepException;
use KaririCode\QueryFilter\Exception\InvalidPageException;
use KaririCode\QueryFilter\Exception\InvalidQueryException;
use KaririCode\QueryFilter\Exception\InvalidSortException;
use KaririCode\QueryFilter\Exception\InvalidValueException;
use KaririCode\QueryFilter\Exception\ListTooLongException;
use KaririCode\QueryFilter\Exception\MalformedFilterException;
use KaririCode\QueryFilter\Exception\OperatorNotAllowedException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use KaririCode\QueryFilter\Exception\TextTooLongException;
use KaririCode\QueryFilter\Exception\TooManyConditionsException;
use KaririCode\QueryFilter\Exception\UnknownFieldException;
use KaririCode\QueryFilter\Query;
use KaririCode\QueryFilter\QueryParser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group as TestGroup;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(QueryParser::class)]
#[CoversClass(Filters::class)]
#[CoversClass(Values::class)]
#[CoversClass(FilterTooDeepException::class)]
#[CoversClass(InvalidPageException::class)]
#[CoversClass(InvalidSortException::class)]
#[CoversClass(InvalidValueException::class)]
#[CoversClass(ListTooLongException::class)]
#[CoversClass(MalformedFilterException::class)]
#[CoversClass(OperatorNotAllowedException::class)]
#[CoversClass(TextTooLongException::class)]
#[CoversClass(TooManyConditionsException::class)]
#[CoversClass(UnknownFieldException::class)]
final class QueryParserTest extends TestCase
{
    // ── The whole query ──────────────────────────────────────────────────

    #[Test]
    public function noParameterIsTheDefaultSortOnTheFirstPage(): void
    {
        $query = self::parse([]);

        self::assertNull($query->filter);
        self::assertSame('id', $query->sorts[0]->field->name);
        self::assertSame(Direction::Desc, $query->sorts[0]->direction);
        self::assertSame([1, 10], [$query->page->number, $query->page->size]);
    }

    #[Test]
    public function anEmptyFilterIsNoFilter(): void
    {
        self::assertNull(self::parse(['filter' => []])->filter);
    }

    // ── Filters ──────────────────────────────────────────────────────────

    #[Test]
    public function aValueIsEqAndAnObjectNamesItsOperators(): void
    {
        $eq = self::condition(self::parse(['filter' => ['status' => 'paid']])->filter);

        self::assertSame([Operator::Eq, ['paid']], [$eq->operator, $eq->values]);

        $both = self::parse(['filter' => ['total' => ['gte' => '10', 'lt' => '20.5']]])->filter;
        self::assertInstanceOf(Group::class, $both);
        self::assertSame(Logical::And, $both->logical);
        self::assertSame([[Operator::Gte, [10.0]], [Operator::Lt, [20.5]]], array_map(static fn(Node $node): array => [self::condition($node)->operator, self::condition($node)->values], $both->children));
    }

    #[Test]
    public function entriesJoinWithAndAndGroupsNest(): void
    {
        $filter = self::parse(['filter' => ['status' => 'paid', 'or' => [['total' => ['lt' => '5']], ['and' => [['items' => '1'], ['paid' => 'true']]]]]])->filter;

        self::assertInstanceOf(Group::class, $filter);
        self::assertSame(Logical::And, $filter->logical);
        self::assertCount(2, $filter->children);
        $or = $filter->children[1];
        self::assertInstanceOf(Group::class, $or);
        self::assertSame(Logical::Or, $or->logical);
        $and = $or->children[1];
        self::assertInstanceOf(Group::class, $and);
        self::assertSame([[1], [true]], array_map(static fn(Node $node): array => self::condition($node)->values, $and->children));
    }

    #[Test]
    public function aGroupDropsItsEmptyMembers(): void
    {
        $filter = self::parse(['filter' => ['or' => [[], ['status' => 'open'], []]]])->filter;

        self::assertInstanceOf(Group::class, $filter);
        self::assertCount(1, $filter->children);
        self::assertSame(['open'], self::condition($filter->children[0])->values);
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function malformedFilters(): iterable
    {
        $object = 'A filter is an object of fields and "and" or "or" groups.';

        yield 'a text' => ['paid', $object];
        yield 'a list' => [['paid'], $object];
        yield 'a group that is not a list' => [['or' => 'paid'], 'The "or" group holds a list of filters.'];
        yield 'an empty group' => [['and' => []], 'The "and" group holds a list of filters.'];
        yield 'a group with keys' => [['or' => ['a' => ['status' => 'paid']]], 'The "or" group holds a list of filters.'];
        yield 'a group of empty filters' => [['or' => [[], []]], 'The "or" group holds at least one filter that is not empty.'];
        yield 'a group member that is a text' => [['or' => ['paid']], $object];
        yield 'an empty operator object' => [['status' => []], 'The field "status" takes a value or an object of operators.'];
        yield 'a list for a field' => [['status' => ['paid', 'open']], 'The field "status" takes a value or an object of operators.'];
    }

    #[Test]
    #[TestGroup('fail-closed')]
    #[DataProvider('malformedFilters')]
    public function aMalformedFilterIsAClientError(mixed $filter, string $message): void
    {
        self::assertRefused(['filter' => $filter], QueryFilterCode::InvalidInput, $message);
    }

    #[Test]
    #[TestGroup('fail-closed')]
    public function aFieldThePolicyLacksIsTypedDataAndNeverInTheMessage(): void
    {
        $unknown = 'The filter names a field it does not take.';

        foreach (['password' => ['password' => 'x'], '<script>' => ['<script>' => 'x'], '5' => ['or' => [['5' => 'x']]]] as $name => $filter) {
            $error = self::assertRefused(['filter' => $filter], QueryFilterCode::UnknownField, $unknown);

            self::assertInstanceOf(UnknownFieldException::class, $error);
            self::assertSame((string) $name, $error->field);
        }
    }

    #[Test]
    #[TestGroup('fail-closed')]
    public function anOperatorTheClientSentIsTypedDataAndNeverInTheMessage(): void
    {
        $refused = 'The field "total" does not take this operator.';

        foreach (['like', '$where', 'contains', str_repeat('a', 33)] as $operator) {
            $error = self::assertRefused(['filter' => ['total' => [$operator => '1']]], QueryFilterCode::OperatorNotAllowed, $refused);

            self::assertInstanceOf(OperatorNotAllowedException::class, $error);
            self::assertSame($operator, $error->operator);
        }
    }

    #[Test]
    #[TestGroup('fail-closed')]
    public function theTreeStaysWithinTheDepthAndTheConditionsOfThePolicy(): void
    {
        $two = ['or' => [['and' => [['status' => 'paid'], ['items' => '1']]], ['items' => '2']]];

        self::assertInstanceOf(Group::class, self::parse(['filter' => $two])->filter);
        self::assertRefused(['filter' => ['or' => [['and' => [['or' => [['items' => '1']]]]]]]], QueryFilterCode::TooDeep, 'The filter nests "and" and "or" groups more than 2 levels deep.');

        $five = ['items' => ['gte' => '1', 'lte' => '9', 'ne' => '5'], 'status' => 'paid', 'or' => [['total' => '1']]];

        self::assertInstanceOf(Group::class, self::parse(['filter' => $five])->filter);
        self::assertRefused(['filter' => [...$five, 'paid' => 'true']], QueryFilterCode::TooManyConditions, 'The filter holds more than 5 conditions.');
    }

    /** @return iterable<string, array{array<string, mixed>, QueryFilterCode, string}> */
    public static function costlyFilters(): iterable
    {
        yield 'groups too deep' => [['or' => [['and' => [['or' => [['items' => '1']]]]]]], QueryFilterCode::TooDeep, 'The filter nests "and" and "or" groups more than 2 levels deep.'];
        yield 'too many conditions' => [['or' => array_fill(0, 6, ['items' => '1'])], QueryFilterCode::TooManyConditions, 'The filter holds more than 5 conditions.'];
        yield 'a list too long' => [['items' => ['in' => '1,2,3,4,5']], QueryFilterCode::ListTooLong, 'The list for "items" holds more than 4 values.'];
        yield 'a text too long' => [['status' => str_repeat('x', 9)], QueryFilterCode::TextTooLong, 'The value for "status" is longer than 8 characters.'];
        yield 'a long text inside a list' => [['status' => ['in' => ['ok', str_repeat('x', 9)]]], QueryFilterCode::TextTooLong, 'The value for "status" is longer than 8 characters.'];
    }

    /** @param array<string, mixed> $filter */
    #[Test]
    #[TestGroup('fail-closed')]
    #[DataProvider('costlyFilters')]
    public function aFilterThatCostsMoreThanTheLimitsIsRefused(array $filter, QueryFilterCode $code, string $message): void
    {
        self::assertRefused(['filter' => $filter], $code, $message);
    }

    // ── Values ───────────────────────────────────────────────────────────

    /** @return iterable<string, array{string, mixed, mixed}> */
    public static function values(): iterable
    {
        yield 'a text' => ['status', 'paid', 'paid'];
        yield 'an empty text' => ['status', '', ''];
        yield 'a text beyond ASCII' => ['status', 'ação', 'ação'];
        yield 'an integer' => ['items', '42', 42];
        yield 'a negative integer' => ['items', '-7', -7];
        yield 'zero' => ['items', '0', 0];
        yield 'the largest integer' => ['items', '9223372036854775807', PHP_INT_MAX];
        yield 'an integer as such' => ['items', 7, 7];
        yield 'a number' => ['total', '12.5', 12.5];
        yield 'a negative number' => ['total', '-0.25', -0.25];
        yield 'a number with an exponent' => ['total', '1.5e3', 1500.0];
        yield 'a number with a negative exponent' => ['total', '25E-1', 2.5];
        yield 'a whole number' => ['total', '7', 7.0];
        yield 'a number as an integer' => ['total', 7, 7];
        yield 'a number as a float' => ['total', 7.5, 7.5];
        yield 'true' => ['paid', 'true', true];
        yield 'one' => ['paid', '1', true];
        yield 'false' => ['paid', 'false', false];
        yield 'zero as false' => ['paid', '0', false];
        yield 'a boolean as such' => ['paid', false, false];
    }

    #[Test]
    #[DataProvider('values')]
    public function aValueIsReadAsTheFieldsType(string $field, mixed $raw, mixed $expected): void
    {
        self::assertSame([$expected], self::condition(self::parse(['filter' => [$field => $raw]])->filter)->values);
    }

    /** @return iterable<string, array{string, string}> */
    public static function moments(): iterable
    {
        yield 'a date is midnight in UTC' => ['2026-05-01', '2026-05-01T00:00:00.000+00:00'];
        yield 'Z' => ['2026-05-01T10:20:30Z', '2026-05-01T10:20:30.000+00:00'];
        yield 'lower case' => ['2026-05-01t10:20:30z', '2026-05-01T10:20:30.000+00:00'];
        yield 'a space between' => ['2026-05-01 10:20:30Z', '2026-05-01T10:20:30.000+00:00'];
        yield 'an offset' => ['2026-05-01T10:20:30-03:00', '2026-05-01T13:20:30.000+00:00'];
        yield 'an offset that changes the day' => ['2026-05-01T23:30:00-03:00', '2026-05-02T02:30:00.000+00:00'];
        yield 'tenths' => ['2026-05-01T10:20:30.5+01:30', '2026-05-01T08:50:30.500+00:00'];
        yield 'milliseconds' => ['2026-05-01T10:20:30.123Z', '2026-05-01T10:20:30.123+00:00'];
        yield 'a leap day' => ['2028-02-29', '2028-02-29T00:00:00.000+00:00'];
        yield 'the last moment of a day' => ['2026-12-31T23:59:59.999Z', '2026-12-31T23:59:59.999+00:00'];
        yield 'the largest offset' => ['2026-05-01T00:00:00+23:59', '2026-04-30T00:01:00.000+00:00'];
    }

    #[Test]
    #[DataProvider('moments')]
    public function aDateIsAMomentInUtc(string $raw, string $expected): void
    {
        $value = self::condition(self::parse(['filter' => ['created_at' => $raw]])->filter)->values[0];

        self::assertInstanceOf(DateTimeImmutable::class, $value);
        self::assertSame($expected, $value->format('Y-m-d\TH:i:s.vP'));
    }

    /** @return iterable<string, array{string, mixed, string}> */
    public static function misfits(): iterable
    {
        $integer = 'an integer';
        $number = 'a number';
        $moment = 'a date and time (RFC 3339, to the millisecond)';

        yield 'a text that is not UTF-8' => ['status', "\xC3\x28", 'a text'];
        yield 'a list for a text' => ['status', ['eq' => ['paid']], 'a text'];
        yield 'an integer with a sign only' => ['items', '-', $integer];
        yield 'an integer with a leading zero' => ['items', '007', $integer];
        yield 'an integer with a plus' => ['items', '+7', $integer];
        yield 'an integer with spaces' => ['items', ' 7', $integer];
        yield 'an integer past PHP_INT_MAX' => ['items', '9223372036854775808', $integer];
        yield 'an integer with a fraction' => ['items', '7.0', $integer];
        yield 'an integer with an exponent' => ['items', '1e3', $integer];
        yield 'a float for an integer' => ['items', 7.0, $integer];
        yield 'a boolean for an integer' => ['items', true, $integer];
        yield 'a number with a dot first' => ['total', '.5', $number];
        yield 'a number with a dot last' => ['total', '5.', $number];
        yield 'a number past the doubles' => ['total', '1e999', $number];
        yield 'infinity' => ['total', 'INF', $number];
        yield 'a hexadecimal number' => ['total', '0x1A', $number];
        yield 'a number with a comma' => ['total', '1,5', $number];
        yield 'a float infinity' => ['total', INF, $number];
        yield 'yes for a boolean' => ['paid', 'yes', 'true or false'];
        yield 'an integer for a boolean' => ['paid', 1, 'true or false'];
        yield 'no offset' => ['created_at', '2026-05-01T10:20:30', $moment];
        yield 'micro seconds' => ['created_at', '2026-05-01T10:20:30.1234Z', $moment];
        yield 'no seconds' => ['created_at', '2026-05-01T10:20Z', $moment];
        yield 'not in the calendar' => ['created_at', '2026-02-29', $moment];
        yield 'month thirteen' => ['created_at', '2026-13-01', $moment];
        yield 'hour twenty-four' => ['created_at', '2026-05-01T24:00:00Z', $moment];
        yield 'minute sixty' => ['created_at', '2026-05-01T10:60:00Z', $moment];
        yield 'a leap second' => ['created_at', '2026-06-30T23:59:60Z', $moment];
        yield 'an offset of a day' => ['created_at', '2026-05-01T10:00:00+24:00', $moment];
        yield 'an offset minute sixty' => ['created_at', '2026-05-01T10:00:00+01:60', $moment];
        yield 'a timestamp' => ['created_at', '1714557630', $moment];
        yield 'a new line after a date' => ['created_at', "2026-05-01\n", $moment];
        yield 'an integer for a date' => ['created_at', 20260501, $moment];
    }

    #[Test]
    #[TestGroup('fail-closed')]
    #[DataProvider('misfits')]
    public function aValueThatDoesNotReadAsTheTypeIsAClientError(string $field, mixed $raw, string $expected): void
    {
        self::assertRefused(['filter' => [$field => $raw]], QueryFilterCode::InvalidValue, "The value for \"{$field}\" must be {$expected}.");
    }

    #[Test]
    #[TestGroup('fail-closed')]
    public function aTextIsMeasuredInCharacters(): void
    {
        self::assertSame([str_repeat('ç', 8)], self::condition(self::parse(['filter' => ['status' => str_repeat('ç', 8)]])->filter)->values);
        self::assertRefused(['filter' => ['status' => str_repeat('ç', 9)]], QueryFilterCode::TextTooLong, 'The value for "status" is longer than 8 characters.');
        self::assertRefused(['filter' => ['status' => ['in' => ['ok', str_repeat('x', 9)]]]], QueryFilterCode::TextTooLong, 'The value for "status" is longer than 8 characters.');
    }

    #[Test]
    #[TestGroup('fail-closed')]
    public function existsTakesTrueOrFalse(): void
    {
        foreach (['true' => true, '1' => true, 'false' => false, '0' => false] as $raw => $expected) {
            self::assertSame([$expected], self::condition(self::parse(['filter' => ['total' => ['exists' => (string) $raw]]])->filter)->values);
        }

        self::assertSame([true], self::condition(self::parse(['filter' => ['total' => ['exists' => true]]])->filter)->values);
        self::assertRefused(['filter' => ['total' => ['exists' => 'yes']]], QueryFilterCode::InvalidValue, 'The value for "total" must be true or false.');
        self::assertRefused(['filter' => ['total' => ['exists' => ['true']]]], QueryFilterCode::InvalidValue, 'The value for "total" must be true or false.');
    }

    #[Test]
    #[TestGroup('fail-closed')]
    public function aListIsCommaSeparatedOrAListWithinTheLimit(): void
    {
        self::assertSame([1, 2, 3], self::condition(self::parse(['filter' => ['items' => ['in' => '1,2,3']]])->filter)->values);
        self::assertSame(['a', 'b'], self::condition(self::parse(['filter' => ['status' => ['nin' => ['a', 'b']]]])->filter)->values);
        self::assertSame(['', ''], self::condition(self::parse(['filter' => ['status' => ['in' => ',']]])->filter)->values);
        self::assertSame([1, 2, 3, 4], self::condition(self::parse(['filter' => ['items' => ['in' => '1,2,3,4']]])->filter)->values);

        $list = 'a list of one or more values, each an integer';

        self::assertRefused(['filter' => ['items' => ['in' => '1,2,3,4,5']]], QueryFilterCode::ListTooLong, 'The list for "items" holds more than 4 values.');
        self::assertRefused(['filter' => ['items' => ['in' => []]]], QueryFilterCode::InvalidValue, "The value for \"items\" must be {$list}.");
        self::assertRefused(['filter' => ['items' => ['in' => ['a' => '1']]]], QueryFilterCode::InvalidValue, "The value for \"items\" must be {$list}.");
        self::assertRefused(['filter' => ['items' => ['in' => 7]]], QueryFilterCode::InvalidValue, "The value for \"items\" must be {$list}.");
        self::assertRefused(['filter' => ['items' => ['in' => '1,x']]], QueryFilterCode::InvalidValue, "The value for \"items\" must be {$list}.");
        self::assertRefused(['filter' => ['items' => ['in' => '1,,2']]], QueryFilterCode::InvalidValue, "The value for \"items\" must be {$list}.");
    }

    #[Test]
    #[TestGroup('fail-closed')]
    public function aLongTextIsNotSplitPastTheLimitOfAListOrASort(): void
    {
        $long = str_repeat('1,', 1_000_000);
        memory_reset_peak_usage();
        $before = memory_get_usage();

        self::assertRefused(['filter' => ['items' => ['in' => $long]]], QueryFilterCode::ListTooLong, 'The list for "items" holds more than 4 values.');
        self::assertRefused(['sort' => $long], QueryFilterCode::InvalidSort, 'The sort holds more than 3 fields.');
        self::assertLessThan(8 * 1_048_576, memory_get_peak_usage() - $before);
    }

    // ── Sorts ────────────────────────────────────────────────────────────

    #[Test]
    public function aSortIsAscendingOrDescendingWithAMinus(): void
    {
        $sorts = self::parse(['sort' => 'total,-created_at'])->sorts;

        self::assertSame([['total', Direction::Asc], ['created_at', Direction::Desc]], array_map(static fn(Sort $sort): array => [$sort->field->name, $sort->direction], $sorts));
        self::assertSame(['-total', 'id'], array_map(static fn(Sort $sort): string => ($sort->direction === Direction::Desc ? '-' : '') . $sort->field->name, self::parse(['sort' => ['-total', 'id']])->sorts));
        self::assertSame([], (new QueryParser(new FilterPolicy([new Field('a', FieldType::Text)])))->parse([])->sorts);
        self::assertCount(3, self::parse(['sort' => 'total,id,-created_at'])->sorts, 'as many as the limit');
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function badSorts(): iterable
    {
        $names = 'The sort is one or more field names, separated by commas.';
        $unknown = 'The sort names a field the policy does not have.';

        yield 'an integer' => [7, $names];
        yield 'an empty list' => [[], $names];
        yield 'a list with keys' => [['a' => 'total'], $names];
        yield 'too many' => ['total,id,created_at,items', 'The sort holds more than 3 fields.'];
        yield 'an unknown field' => ['price', $unknown];
        yield 'nothing' => ['', $unknown];
        yield 'a minus alone' => ['-', $unknown];
        yield 'two minuses' => ['--total', $unknown];
        yield 'a plus' => ['+total', $unknown];
        yield 'a space' => ['total, id', $unknown];
        yield 'not a text' => [[7], $unknown];
        yield 'a field that cannot be sorted' => ['status', 'The field "status" cannot be sorted.'];
        yield 'a field twice' => ['total,-total', 'The sort names the field "total" twice.'];
    }

    #[Test]
    #[TestGroup('fail-closed')]
    #[DataProvider('badSorts')]
    public function aSortOutOfThePolicyIsAClientError(mixed $sort, string $message): void
    {
        self::assertRefused(['sort' => $sort], QueryFilterCode::InvalidSort, $message);
    }

    // ── Pages ────────────────────────────────────────────────────────────

    #[Test]
    public function aPageTakesANumberAndASize(): void
    {
        self::assertSame([3, 25, 50], self::page(['number' => '3', 'size' => '25']));
        self::assertSame([2, 10, 10], self::page(['number' => 2]));
        self::assertSame([1, 50, 0], self::page(['size' => 50]));
        self::assertSame([20, 50, 950], self::page(['number' => '20', 'size' => '50']));
        self::assertSame([1000, 1, 999], self::page(['number' => '1000', 'size' => '1']));
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function badPages(): iterable
    {
        $number = 'The page number is a whole number from 1.';
        $size = 'The page size is a whole number from 1.';

        yield 'a text' => ['2', 'The page takes only page[number] and page[size].'];
        yield 'another key' => [['offset' => '10'], 'The page takes only page[number] and page[size].'];
        yield 'a list' => [['2'], 'The page takes only page[number] and page[size].'];
        yield 'number zero' => [['number' => '0'], $number];
        yield 'number zero as an integer' => [['number' => 0], $number];
        yield 'a negative number' => [['number' => '-1'], $number];
        yield 'a number with a leading zero' => [['number' => '01'], $number];
        yield 'a number with a fraction' => [['number' => '1.5'], $number];
        yield 'a number of ten digits' => [['number' => '1000000000'], $number];
        yield 'a number as a float' => [['number' => 2.0], $number];
        yield 'size zero' => [['size' => '0'], $size];
        yield 'a size that is a word' => [['size' => 'all'], $size];
        yield 'a size past the largest' => [['size' => '51'], 'The page size is at most 50.'];
        yield 'a page past the window' => [['number' => '21', 'size' => '50'], 'The page ends within the first 1000 results.'];
        yield 'a page far past the window' => [['number' => '999999999'], 'The page ends within the first 1000 results.'];
    }

    #[Test]
    #[TestGroup('fail-closed')]
    #[DataProvider('badPages')]
    public function aPageOutOfTheLimitsIsAClientError(mixed $page, string $message): void
    {
        self::assertRefused(['page' => $page], QueryFilterCode::InvalidPage, $message);
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private static function policy(): FilterPolicy
    {
        $id = new Field('id', FieldType::Integer, sortable: true);

        return new FilterPolicy(
            [
                $id,
                new Field('status', FieldType::Text),
                new Field('total', FieldType::Number, sortable: true),
                new Field('items', FieldType::Integer, sortable: true),
                new Field('paid', FieldType::Boolean),
                new Field('created_at', FieldType::DateTime, sortable: true),
            ],
            new Limits(maxConditions: 5, maxListSize: 4, maxTextLength: 8, defaultPageSize: 10, maxPageSize: 50, maxWindow: 1000),
            [new Sort($id, Direction::Desc)],
        );
    }

    /** @param array<array-key, mixed> $parameters */
    private static function parse(array $parameters): Query
    {
        return (new QueryParser(self::policy()))->parse($parameters);
    }

    private static function condition(?Node $node): Condition
    {
        self::assertInstanceOf(Condition::class, $node);

        return $node;
    }

    /**
     * @param array<array-key, mixed> $page
     *
     * @return array{int, int, int}
     */
    private static function page(array $page): array
    {
        $parsed = self::parse(['page' => $page])->page;

        return [$parsed->number, $parsed->size, $parsed->offset()];
    }

    /** @param array<array-key, mixed> $parameters */
    private static function assertRefused(array $parameters, QueryFilterCode $code, string $message): InvalidQueryException
    {
        try {
            self::parse($parameters);
            self::fail('an InvalidQueryException was expected');
        } catch (InvalidQueryException $error) {
            self::assertSame($code, $error->errorCode);
            self::assertSame(sprintf('[QF_%d] %s', $code->value, $message), $error->getMessage());

            return $error;
        }
    }
}
