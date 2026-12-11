# OpenSearch Search Adapter

## Purpose

`orbito/core-search-adapter-opensearch` owns Orbito's dependency on the OpenSearch PHP SDK and supplies the default implementation of the Shared Search engine contract.

## Capabilities

- Install the OpenSearch PHP SDK with the backend and discover `SearchAdapterOpenSearchServiceProvider` automatically.
- List the index definitions registered by Orbito modules and show which indices or aliases exist in OpenSearch.
- Rebuild indices from registered document sources and publish them through stable search aliases.
- Derive OpenSearch field mappings, search fields, and sort keys from an index class with PHP attributes.
- Build OpenSearch requests with pagination, full-text search, and configured sort fields.
- Execute searches through the application client contract and return the matching document IDs and exact total to Shared Search. Missing `#[OpenSearchResource]` attributes, invalid index definitions, and failed or incomplete OpenSearch responses produce `SearchFailed`.

## Setup

1. From the backend root, install the package with `composer require orbito/core-search-adapter-opensearch`. The backend already declares this package as a runtime dependency, so `composer install` installs it in existing checkouts.
2. Set `OPENSEARCH_URL` if the backend cannot reach OpenSearch at `http://opensearch:9200`. Set `opensearch.connect_timeout` and `opensearch.timeout` to override the default connection timeout of 2 seconds and request timeout of 5 seconds. Both values must be finite, non-negative numbers of seconds.
3. Use a shared Laravel cache store with renewable atomic locks for reindexing across processes. The backend uses Redis by default.

## Usage

From the backend root, run `php bin/artisan opensearch:indices:list` to display registered resource types, index names, and readiness status. An index is shown as `Ready` when all checks pass. The existence check reports `Not created` when the index name or alias is absent.

The command reads index definitions from registered search resources with the `#[OpenSearchResource]` attribute.

Run `php bin/artisan opensearch:indices:reindex` to rebuild all registered OpenSearch resources. Pass a comma-separated list of resource types to rebuild specific resources, for example `php bin/artisan opensearch:indices:reindex projects`. Every resource declares an `IndexDocumentSource` implementation in the `documentSource` argument of `#[OpenSearchResource]`.

Reindexing writes up to 500 documents per batch to a new physical index and switches the search alias after a successful refresh. Previous and incomplete physical indices are retained.

Define an index class in the integration module. Use `#[Index]` to specify the index name or alias. Set the `name` argument of `#[Field]` to the OpenSearch field name. The indexer reads the value from the annotated PHP property. Put `#[OpenSearchResource]` on the Shared Search resource to declare its index definition and query builder. A custom builder implements `ResourceQueryBuilder` and returns the `query` clause of the OpenSearch request.

```php
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Field;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Index;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSource;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\QueryBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Resource\Attribute\OpenSearchResource;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDocument;
use Orbito\Shared\Search\Application\Search\Contract\SearchResource;

#[Index(name: 'examples-v1')]
final readonly class ExampleIndex
{
    public function __construct(
        #[Field(name: 'display_name', type: FieldType::Text, searchable: true, sortKey: 'name')]
        public string $displayName,

        #[Field(name: 'description', type: FieldType::Text, searchable: true)]
        public ?string $description,
    ) {
    }
}

/**
 * @implements IndexDocumentSource<ExampleIndex>
 */
final readonly class ExampleDocumentSource implements IndexDocumentSource
{
    public function documents(): iterable
    {
        yield new IndexDocument(id: 'example-1', source: new ExampleIndex(displayName: 'Example', description: null));
    }
}

#[OpenSearchResource(
    indexDefinition: ExampleIndex::class,
    queryBuilder: QueryBuilder::class,
    documentSource: ExampleDocumentSource::class,
)]
final readonly class ExampleSearchResource implements SearchResource
{
    public function type(): string
    {
        return 'examples';
    }
}
```

Register the resource in your module service provider under `SearchResourceRegistry::TAG` from Shared Search.

```php
protected array $tags = [
    SearchResourceRegistry::TAG => [ExampleSearchResource::class],
];
```

Pass the index definition to `IndexMappingBuilder::build()` to generate the `mappings` section when creating the index. `TextFieldMappingBuilder` adds a `keyword` subfield to sortable text properties. `DefaultFieldMappingBuilder` maps keyword properties directly.

Register specialized `FieldMappingBuilder` implementations under `IndexMappingBuilder::TAG`. The index builder selects the first field builder that supports the field type and falls back to the default builder. Create and populate the index before running searches. [OpenSearch Search API](https://docs.opensearch.org/latest/api-reference/search-apis/search/)
