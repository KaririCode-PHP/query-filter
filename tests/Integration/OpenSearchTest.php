<?php

declare(strict_types=1);

namespace KaririCode\QueryFilter\Tests\Integration;

use KaririCode\QueryFilter\Core\Compiler\ElasticsearchCompiler;
use PHPUnit\Framework\Attributes\CoversClass;

/** The scenarios on OpenSearch, named by QUERY_FILTER_OPENSEARCH_URL (`http://127.0.0.1:9201`). */
#[CoversClass(ElasticsearchCompiler::class)]
final class OpenSearchTest extends SearchTestCase
{
    #[\Override]
    protected static function urlVariable(): string
    {
        return 'QUERY_FILTER_OPENSEARCH_URL';
    }
}
