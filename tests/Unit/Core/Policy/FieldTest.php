<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Policy;

use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\InvalidPolicyException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Field::class)]
#[CoversClass(FieldType::class)]
#[CoversClass(InvalidPolicyException::class)]
final class FieldTest extends TestCase
{
    #[Test]
    public function aFieldTakesEveryOperatorOfItsTypeUnlessItNamesFewer(): void
    {
        $field = new Field('status', FieldType::Text);

        self::assertSame(FieldType::Text->operators(), $field->operators());
        self::assertNull($field->operators);
        self::assertTrue($field->takes(Operator::Contains));
        self::assertFalse($field->takes(Operator::Gt));
        self::assertFalse($field->sortable);

        $narrow = new Field('status', FieldType::Text, operators: [Operator::In, Operator::Eq]);

        self::assertSame([Operator::In, Operator::Eq], $narrow->operators());
        self::assertTrue($narrow->takes(Operator::Eq));
        self::assertFalse($narrow->takes(Operator::Contains));
    }

    #[Test]
    public function eachTypeTakesItsOperators(): void
    {
        $all = [Operator::Eq, Operator::Ne, Operator::Gt, Operator::Gte, Operator::Lt, Operator::Lte, Operator::In, Operator::Nin, Operator::Exists];

        self::assertSame([Operator::Eq, Operator::Ne, Operator::In, Operator::Nin, Operator::Contains, Operator::StartsWith, Operator::EndsWith, Operator::Exists], FieldType::Text->operators());
        self::assertSame([Operator::Eq, Operator::Ne, Operator::Exists], FieldType::Boolean->operators());
        self::assertSame($all, FieldType::Integer->operators());
        self::assertSame($all, FieldType::Number->operators());
        self::assertSame($all, FieldType::DateTime->operators());
    }

    #[Test]
    public function aFieldIsStoredAsItsTargetOrItsName(): void
    {
        self::assertSame('total', (new Field('total', FieldType::Number))->storedAs());
        self::assertSame('o.total_amount', (new Field('total', FieldType::Number, target: 'o.total_amount'))->storedAs());
    }

    #[Test]
    public function aFieldThatOnlySortsTakesNoOperator(): void
    {
        $field = new Field('rank', FieldType::Integer, operators: [], sortable: true);

        self::assertSame([], $field->operators());
        self::assertFalse($field->takes(Operator::Eq));
    }

    /** @return iterable<string, array{string}> */
    public static function goodNames(): iterable
    {
        yield 'a letter' => ['a'];
        yield 'an underscore first' => ['_id'];
        yield 'digits after the first' => ['line2'];
        yield 'four segments' => ['a.b.c.d'];
        yield 'sixty-four characters' => [str_repeat('x', 64)];
    }

    #[Test]
    #[DataProvider('goodNames')]
    public function aNameIsOneToFourIdentifiers(string $name): void
    {
        self::assertSame($name, (new Field($name, FieldType::Text))->name);
        self::assertSame($name, (new Field('field', FieldType::Text, target: $name))->storedAs());
    }

    /** @return iterable<string, array{string}> */
    public static function badNames(): iterable
    {
        yield 'empty' => [''];
        yield 'a digit first' => ['2nd'];
        yield 'a hyphen' => ['created-at'];
        yield 'a space' => ['created at'];
        yield 'five segments' => ['a.b.c.d.e'];
        yield 'an empty segment' => ['a..b'];
        yield 'a dot last' => ['a.'];
        yield 'sixty-five characters' => [str_repeat('x', 65)];
        yield 'a quote' => ['a"b'];
        yield 'a new line last' => ["status\n"];
        yield 'a letter beyond ASCII' => ['preço'];
    }

    #[Test]
    #[Group('fail-closed')]
    #[DataProvider('badNames')]
    public function aNameOrATargetOutOfTheRulesIsRefused(string $name): void
    {
        self::assertSame($name, self::assertRefused(static fn(): Field => new Field($name, FieldType::Text), 'is not one to four dot-separated identifiers of letters, digits and "_".')->name);
        self::assertSame($name, self::assertRefused(static fn(): Field => new Field('field', FieldType::Text, target: $name), 'is not one to four dot-separated identifiers')->name);
        self::assertSame($name, self::assertRefused(static fn(): Field => new Field($name, FieldType::Text, target: 'stored_as'), 'is not one to four dot-separated identifiers')->name, 'a valid target does not excuse the name');
    }

    #[Test]
    #[Group('fail-closed')]
    public function anOperatorTheTypeDoesNotTakeIsRefused(): void
    {
        self::assertSame('price', self::assertRefused(static fn(): Field => new Field('price', FieldType::Number, operators: [Operator::Contains]), 'The field "price" lists operators its type takes, each once.')->name);
        self::assertRefused(static fn(): Field => new Field('paid', FieldType::Boolean, operators: [Operator::Gt]), 'each once');
    }

    #[Test]
    #[Group('fail-closed')]
    public function anOperatorNamedTwiceOrNotAnOperatorIsRefused(): void
    {
        self::assertRefused(static fn(): Field => new Field('status', FieldType::Text, operators: [Operator::Eq, Operator::Eq]), 'each once');
        // @phpstan-ignore argument.type (the policy is often built from configuration: the check is the point)
        self::assertRefused(static fn(): Field => new Field('status', FieldType::Text, operators: ['eq']), 'each once');
        // @phpstan-ignore argument.type
        self::assertRefused(static fn(): Field => new Field('status', FieldType::Text, operators: ['first' => Operator::Eq]), 'each once');
    }

    #[Test]
    #[Group('fail-closed')]
    public function aFieldWithNoOperatorMustSort(): void
    {
        self::assertSame('rank', self::assertRefused(static fn(): Field => new Field('rank', FieldType::Integer, operators: []), 'The field "rank" takes at least one operator, or is sortable.')->name);
    }

    /** @param \Closure(): mixed $build */
    private static function assertRefused(\Closure $build, string $rule): InvalidPolicyException
    {
        try {
            $build();
            self::fail('an InvalidPolicyException was expected');
        } catch (InvalidPolicyException $error) {
            self::assertSame(QueryFilterCode::InvalidPolicy, $error->errorCode);
            self::assertStringStartsWith('[QF_4370] ', $error->getMessage());
            self::assertStringContainsString($rule, $error->getMessage());

            return $error;
        }
    }
}
