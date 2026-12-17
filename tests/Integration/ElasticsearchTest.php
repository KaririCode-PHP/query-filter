<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use KaririCode\QueryFilter\Core\Compiler\ElasticsearchCompiler;
use PHPUnit\Framework\Attributes\CoversClass;

/** The scenarios on Elasticsearch, named by QUERY_FILTER_ELASTICSEARCH_URL (`http://127.0.0.1:9200`). */
#[CoversClass(ElasticsearchCompiler::class)]
final class ElasticsearchTest extends SearchTestCase
{
    #[\Override]
    protected static function urlVariable(): string
    {
        return 'QUERY_FILTER_ELASTICSEARCH_URL';
    }
}
