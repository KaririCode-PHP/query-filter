<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Unit\Core\Policy;

use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Enum\FieldType;
use KaririCode\QueryFilter\Enum\Operator;
use KaririCode\QueryFilter\Exception\PolicyException;
use KaririCode\QueryFilter\Exception\QueryFilterCode;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(Field::class)]
#[CoversClass(FieldType::class)]
#[CoversClass(PolicyException::class)]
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
    #[DataProvider('badNames')]
    public function aNameOrATargetOutOfTheRulesIsRefused(string $name): void
    {
        self::assertRefused(static fn(): Field => new Field($name, FieldType::Text), 'names fields and targets by one to four dot-separated identifiers');
        self::assertRefused(static fn(): Field => new Field('field', FieldType::Text, target: $name), 'names fields and targets');
    }

    #[Test]
    public function anOperatorTheTypeDoesNotTakeIsRefused(): void
    {
        self::assertRefused(static fn(): Field => new Field('price', FieldType::Number, operators: [Operator::Contains]), 'a list of operators its type takes, each once');
        self::assertRefused(static fn(): Field => new Field('paid', FieldType::Boolean, operators: [Operator::Gt]), 'each once');
    }

    #[Test]
    public function anOperatorNamedTwiceOrNotAnOperatorIsRefused(): void
    {
        self::assertRefused(static fn(): Field => new Field('status', FieldType::Text, operators: [Operator::Eq, Operator::Eq]), 'each once');
        // @phpstan-ignore argument.type (the policy is often built from configuration: the check is the point)
        self::assertRefused(static fn(): Field => new Field('status', FieldType::Text, operators: ['eq']), 'each once');
        // @phpstan-ignore argument.type
        self::assertRefused(static fn(): Field => new Field('status', FieldType::Text, operators: ['first' => Operator::Eq]), 'each once');
    }

    #[Test]
    public function aFieldWithNoOperatorMustSort(): void
    {
        self::assertRefused(static fn(): Field => new Field('rank', FieldType::Integer, operators: []), 'gives a field at least one operator, or makes it sortable');
    }

    /** @param \Closure(): mixed $build */
    private static function assertRefused(\Closure $build, string $rule): void
    {
        try {
            $build();
            self::fail('a PolicyException was expected');
        } catch (PolicyException $error) {
            self::assertSame(QueryFilterCode::InvalidPolicy, $error->errorCode);
            self::assertStringStartsWith('[QF_4370] The policy setting "fields" ', $error->getMessage());
            self::assertStringContainsString($rule, $error->getMessage());
        }
    }
}
