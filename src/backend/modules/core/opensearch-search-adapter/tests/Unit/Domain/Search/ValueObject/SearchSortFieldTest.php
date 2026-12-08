<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Tests\Unit\Domain\Search\ValueObject;

use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\BooleanField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\TextField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchSortField;
use PHPUnit\Framework\TestCase;

final class SearchSortFieldTest extends TestCase
{
    public function testUsesTheIndexedNameForDirectSorting(): void
    {
        $keyword = new SearchSortField(name: 'reference', field: new KeywordField(name: 'key'));
        $boolean = new SearchSortField(name: 'pinned', field: new BooleanField(name: 'is_pinned'));

        self::assertSame('key', $keyword->indexPath());
        self::assertSame('is_pinned', $boolean->indexPath());
    }

    public function testUsesTheDeclaredKeywordSubfieldPath(): void
    {
        $keyword = new KeywordField(name: 'keyword');
        $title = new TextField(name: 'title', subfields: [$keyword]);
        $sortField = new SearchSortField(name: 'name', field: $title, subfield: $keyword);

        self::assertSame('title.keyword', $sortField->indexPath());
    }

    public function testRejectsSortingOnTextWithoutAKeywordSubfield(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Sorting by a text field requires one of its keyword subfields.');

        new SearchSortField(name: 'title', field: new TextField(name: 'title'));
    }

    public function testRejectsKeywordSubfieldsFromOutsideTheTextField(): void
    {
        $title = new TextField(name: 'title', subfields: [new KeywordField(name: 'keyword')]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Sorting by a text field requires one of its keyword subfields.');

        new SearchSortField(name: 'title', field: $title, subfield: new KeywordField(name: 'keyword'));
    }

    public function testRejectsSubfieldsForDirectSorting(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Only text sort fields can specify a keyword subfield.');

        new SearchSortField(name: 'reference', field: new KeywordField(name: 'key'), subfield: new KeywordField(name: 'keyword'));
    }
}
