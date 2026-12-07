<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Application\Indexing;

use Orbito\Shared\Search\Application\Indexing\SearchIndexer;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\BooleanField;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\TextField;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;
use PHPUnit\Framework\TestCase;

final class SearchIndexerTest extends TestCase
{
    public function testSystemFieldsTakePrecedenceOverProviderFields(): void
    {
        $title = new TextField(name: 'title');
        $index = new SearchIndex(
            name: 'notes-index',
            fields: [$title, new TextField(name: 'id'), new KeywordField(name: 'active')],
            sortFields: [],
        );
        $engine = $this->createMock(SearchEngine::class);
        $engine->expects(self::once())->method('ensureIndex')->with('notes-index', [
            new KeywordField(name: 'id'),
            new BooleanField(name: 'active'),
            $title,
        ]);

        new SearchIndexer(engine: $engine, providers: new SearchProviders())->ensure(index: $index);
    }
}
