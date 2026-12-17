<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Support;

use DateTimeImmutable;
use DateTimeZone;
use KaririCode\QueryFilter\Core\Ast\Sort;
use KaririCode\QueryFilter\Core\Policy\Field;
use KaririCode\QueryFilter\Core\Policy\FilterPolicy;
use KaririCode\QueryFilter\Enum\FieldType;

/**
 * The fixture every backend is checked with: twelve orders whose texts
 * hold the characters each store treats as special (`%`, `_`, `*`, `?`,
 * `!`, `\`), mixed letter case, absent and null values, and dates on both
 * sides of each bound; the policy over them; and the queries, as request
 * parameters, that every backend must answer as ArrayFilter does.
 */
final class Orders
{
    public static function policy(): FilterPolicy
    {
        $id = new Field('id', FieldType::Integer, sortable: true);

        return new FilterPolicy(
            fields: [
                $id,
                new Field('status', FieldType::Text, sortable: true),
                new Field('customer', FieldType::Text, sortable: true),
                new Field('total', FieldType::Number, sortable: true),
                new Field('items', FieldType::Integer, sortable: true),
                new Field('paid', FieldType::Boolean),
                new Field('created_at', FieldType::DateTime, sortable: true),
                new Field('note', FieldType::Text, sortable: true),
                new Field('city', FieldType::Text),
            ],
            defaultSort: [new Sort($id)],
        );
    }

    /**
     * The orders as ArrayFilter reads them: dates as DateTimeImmutable, a null or absent value left out.
     *
     * @return list<array<string, mixed>>
     */
    public static function rows(): array
    {
        $rows = [
            [1, 'paid', 'Ana Souza', 120.5, 3, true, self::at('2026-01-05 10:00:00'), 'gift', 'Fortaleza'],
            [2, 'open', 'bia lima', 15.0, 1, false, self::at('2026-01-06 12:30:00'), null, 'Recife'],
            [3, 'refunded', 'Caio_Melo', 300.0, 7, true, self::at('2026-02-01 08:15:00'), '100% cotton', 'Natal'],
            [4, 'paid', 'Dora%Lins', 99.99, 2, true, self::at('2026-02-14 23:59:59'), null, 'Fortaleza'],
            [5, 'open', 'Edu Prado', 0.0, 0, false, self::at('2026-03-01 00:00:00'), 'call before', null],
            [6, 'cancelled', 'Fábio Reis', 45.5, 2, false, self::at('2026-03-10 15:45:30'), null, 'Crato'],
            [7, 'paid', 'ana maria', 250.0, 5, true, self::at('2026-04-01 09:00:00'), 'Gift wrap', 'Juazeiro do Norte'],
            [8, 'open', 'Gil*Star', 10.0, 1, false, self::at('2026-04-15 18:20:00'), 'a?b', 'Fortaleza'],
            [9, 'paid', 'Hugo!Bang', 75.25, 3, true, self::at('2026-05-20 11:11:11.250'), 'back\\slash', 'Sobral'],
            [10, 'refunded', 'Iris', 500.0, 10, true, self::at('2026-06-30 23:00:00'), 'GIFT', 'Recife'],
            [11, 'open', 'joão', 33.33, 1, null, self::at('2026-07-04 07:07:07'), '', 'Crato'],
            [12, 'paid', 'Ana', 120.5, 3, true, self::at('2026-08-08 08:08:08'), 'gift', 'Fortaleza'],
        ];
        $names = ['id', 'status', 'customer', 'total', 'items', 'paid', 'created_at', 'note', 'city'];

        return array_map(static fn(array $values): array => array_filter(array_combine($names, $values), static fn(mixed $value): bool => $value !== null), $rows);
    }

    /**
     * Queries as request parameters, with the ids that answer them where the scenario states them.
     *
     * @return array<string, array{array<string, mixed>, list<int>|null}>
     */
    public static function cases(): array
    {
        return [
            'no filter: the default sort and page' => [[], range(1, 12)],
            'a value is eq' => [['filter' => ['status' => 'paid']], [1, 4, 7, 9, 12]],
            'eq is exact and keeps case' => [['filter' => ['customer' => 'Ana']], [12]],
            'ne leaves out null' => [['filter' => ['paid' => ['ne' => 'true']]], [2, 5, 6, 8]],
            'ne on a text with nulls' => [['filter' => ['note' => ['ne' => 'gift']]], [3, 5, 7, 8, 9, 10, 11]],
            'in, comma separated' => [['filter' => ['status' => ['in' => 'paid,refunded']]], [1, 3, 4, 7, 9, 10, 12]],
            'in, as a list' => [['filter' => ['status' => ['in' => ['open', 'cancelled']]]], [2, 5, 6, 8, 11]],
            'nin' => [['filter' => ['status' => ['nin' => 'paid,open']]], [3, 6, 10]],
            'nin leaves out null' => [['filter' => ['city' => ['nin' => 'Fortaleza,Recife']]], [3, 6, 7, 9, 11]],
            'gt on a number' => [['filter' => ['total' => ['gt' => '99.99']]], [1, 3, 7, 10, 12]],
            'gte on a number' => [['filter' => ['total' => ['gte' => '120.5']]], [1, 3, 7, 10, 12]],
            'lt on a number' => [['filter' => ['total' => ['lt' => '15']]], [5, 8]],
            'lte on a number' => [['filter' => ['total' => ['lte' => '15']]], [2, 5, 8]],
            'in on integers' => [['filter' => ['items' => ['in' => '1,3']]], [1, 2, 8, 9, 11, 12]],
            'a boolean' => [['filter' => ['paid' => 'false']], [2, 5, 6, 8]],
            'exists false finds absent and null' => [['filter' => ['paid' => ['exists' => 'false']]], [11]],
            'exists true keeps an empty text' => [['filter' => ['note' => ['exists' => 'true']]], [1, 3, 5, 7, 8, 9, 10, 11, 12]],
            'exists false on a text' => [['filter' => ['note' => ['exists' => '0']]], [2, 4, 6]],
            'contains ignores case' => [['filter' => ['customer' => ['contains' => 'ANA']]], [1, 7, 12]],
            'starts_with ignores case' => [['filter' => ['note' => ['starts_with' => 'gift']]], [1, 7, 10, 12]],
            'ends_with' => [['filter' => ['customer' => ['ends_with' => 'LIMA']]], [2]],
            'contains a percent sign' => [['filter' => ['customer' => ['contains' => '%']]], [4]],
            'contains an underscore' => [['filter' => ['customer' => ['contains' => '_']]], [3]],
            'contains an asterisk' => [['filter' => ['customer' => ['contains' => '*']]], [8]],
            'contains a question mark' => [['filter' => ['note' => ['contains' => '?']]], [8]],
            'contains an exclamation mark' => [['filter' => ['customer' => ['contains' => '!b']]], [9]],
            'contains a backslash' => [['filter' => ['note' => ['contains' => '\\']]], [9]],
            'starts_with a percent sign matches nothing else' => [['filter' => ['note' => ['starts_with' => '100%']]], [3]],
            'a date with gte' => [['filter' => ['created_at' => ['gte' => '2026-03-01']]], [5, 6, 7, 8, 9, 10, 11, 12]],
            'a date and time with lt' => [['filter' => ['created_at' => ['lt' => '2026-02-14T23:59:59Z']]], [1, 2, 3]],
            'a date with an offset is a moment' => [['filter' => ['created_at' => '2026-02-14T20:59:59-03:00']], [4]],
            'a date to the millisecond' => [['filter' => ['created_at' => '2026-05-20T11:11:11.25Z']], [9]],
            'a millisecond either side' => [['filter' => ['created_at' => ['gt' => '2026-05-20T11:11:11.249Z', 'lt' => '2026-05-20T11:11:11.251Z']]], [9]],
            'a second without its milliseconds' => [['filter' => ['created_at' => '2026-05-20T11:11:11Z']], []],
            'in on dates' => [['filter' => ['created_at' => ['in' => '2026-01-05T10:00:00Z,2026-08-08T08:08:08Z']]], [1, 12]],
            'two operators on one field' => [['filter' => ['total' => ['gte' => '100', 'lte' => '200']]], [1, 12]],
            'or' => [['filter' => ['or' => [['status' => 'refunded'], ['total' => ['lt' => '12']]]]], [3, 5, 8, 10]],
            'and' => [['filter' => ['and' => [['status' => 'paid'], ['total' => ['gte' => '100']]]]], [1, 7, 12]],
            'and inside or' => [['filter' => ['or' => [['and' => [['status' => 'open'], ['paid' => 'false']]], ['city' => 'Natal']]]], [2, 3, 5, 8]],
            'a filter and a group' => [['filter' => ['city' => 'Fortaleza', 'or' => [['paid' => 'false'], ['items' => ['gte' => '3']]]]], [1, 8, 12]],
            'sort descending with a tie broken' => [['filter' => ['status' => 'paid'], 'sort' => '-total,id'], [7, 1, 12, 4, 9]],
            'sort by text, byte order' => [['sort' => 'customer,id'], [12, 1, 3, 4, 5, 6, 8, 9, 10, 7, 2, 11]],
            'absent and null sort first ascending' => [['sort' => 'note,id'], [2, 4, 6, 11, 3, 10, 7, 8, 9, 5, 1, 12]],
            'absent and null sort last descending' => [['sort' => '-note,id'], [1, 12, 5, 9, 8, 7, 10, 3, 11, 2, 4, 6]],
            'a later page' => [['sort' => '-created_at', 'page' => ['number' => '2', 'size' => '5']], [7, 6, 5, 4, 3]],
            'a short page' => [['filter' => ['city' => 'Fortaleza'], 'sort' => 'id', 'page' => ['size' => '2']], [1, 4]],
            'sort by an integer, then id' => [['filter' => ['items' => ['gte' => '3']], 'sort' => '-items,id'], [10, 3, 7, 1, 9, 12]],
            'nothing matches' => [['filter' => ['status' => 'lost']], []],
        ];
    }

    /** A moment in UTC, written the way SQLite keeps it. */
    public static function at(string $text): DateTimeImmutable
    {
        return new DateTimeImmutable($text, new DateTimeZone('UTC'));
    }

    /** A moment as the text SQL keeps it: `Y-m-d H:i:s`, with `.v` when it has milliseconds (SPEC-001 §5.1). */
    public static function sql(DateTimeImmutable $moment): string
    {
        return $moment->format($moment->format('v') === '000' ? 'Y-m-d H:i:s' : 'Y-m-d H:i:s.v');
    }
}
