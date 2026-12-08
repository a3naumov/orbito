<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Tests\Unit\Domain\Search\ValueObject;

use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\TextField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchIndex;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchSortField;
use PHPUnit\Framework\TestCase;

final class SearchIndexTest extends TestCase
{
    public function testRejectsRepeatedFieldNamesAcrossTypes(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Field names must be unique within search index notes-index.');

        new SearchIndex(
            name: 'notes-index',
            fields: [new KeywordField(name: 'title'), new TextField(name: 'title')],
            sortFields: [],
        );
    }

    public function testRejectsRepeatedPublicSortNames(): void
    {
        $key = new KeywordField(name: 'key');
        $code = new KeywordField(name: 'code');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Sort field names must be unique within search index notes-index.');

        new SearchIndex(
            name: 'notes-index',
            fields: [$key, $code],
            sortFields: [
                new SearchSortField(name: 'reference', field: $key),
                new SearchSortField(name: 'reference', field: $code),
            ],
        );
    }

    public function testRejectsSortFieldsFromOutsideTheIndex(): void
    {
        $key = new KeywordField(name: 'key');
        $sortField = new SearchSortField(name: 'reference', field: new KeywordField(name: 'key'));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Sort field reference must use a field defined in search index notes-index.');

        new SearchIndex(name: 'notes-index', fields: [$key], sortFields: [$sortField]);
    }
}
