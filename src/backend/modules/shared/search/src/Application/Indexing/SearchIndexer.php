<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Indexing;

use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\BooleanField;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;

final readonly class SearchIndexer
{
    public function __construct(
        private SearchEngine $engine,
        private SearchProviders $providers,
    ) {
    }

    /**
     * @throws SearchFailed
     */
    public function ensure(SearchIndex $index): void
    {
        $fields = [new KeywordField(name: 'id'), new BooleanField(name: 'active')];

        foreach ($index->fields as $field) {
            if (!in_array($field->name(), ['id', 'active'], true)) {
                $fields[] = $field;
            }
        }

        $this->engine->ensureIndex(index: $index->name, fields: $fields);
    }

    /**
     * @throws SearchFailed
     */
    public function write(string $resource, string $id): void
    {
        $registration = $this->providers->find(resource: $resource)
            ?? throw new SearchFailed(message: 'No search provider is registered for '.$resource.'.');
        $provider = $registration->indexing();
        $index = $registration->index();
        $this->ensure(index: $index);

        for ($attempt = 0; $attempt < 3; ++$attempt) {
            $version = $this->engine->documentVersion(index: $index->name, id: $id);

            try {
                $source = $provider->resource(id: $id);
            } catch (\Exception $exception) {
                throw new SearchFailed(message: 'Could not load a search document for '.$resource.'.', previous: $exception);
            }

            $fields = null === $source
                ? ['active' => false]
                : ['id' => $id, 'active' => true] + $source->toIndexResource();

            if ($this->engine->put(index: $index->name, id: $id, version: $version, fields: $fields)) {
                return;
            }
        }

        throw new SearchFailed(message: 'Search document changed during indexing.');
    }
}
