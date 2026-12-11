<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Laravel\Provider;

use Illuminate\Contracts\Container\Container;
use OpenSearch\Client;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexingClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexManagementClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\SearchClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Engine\OpensearchSearchEngine;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader\AttributeIndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDocumentSourceResolver;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex\IndexReindexLock;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Reindex\IndexReindexRequestRecorder;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Status\IndexStatusCheck\IndexExistenceCheck;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Status\IndexStatusResolver;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Request\RequestBuilder\Query\ResourceQueryBuilderResolver;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\Field\TextFieldMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\IndexMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Index\LaravelIndexDocumentSourceResolver;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Index\LaravelIndexReindexLock;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Index\LaravelIndexReindexRequestRecorder;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Laravel\Request\LaravelResourceQueryBuilderResolver;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Client\SdkClient;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Client\SdkClientFactory;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Client\SdkIndexManagementClient;
use Orbito\Core\SearchAdapterOpenSearch\Presentation\Search\Console\Command\ListIndicesCommand;
use Orbito\Core\SearchAdapterOpenSearch\Presentation\Search\Console\Command\ReindexIndicesCommand;
use Orbito\Shared\ModuleKit\Infrastructure\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Laravel\Exception\ModuleConfigurationException;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;

final class SearchAdapterOpenSearchServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        SearchEngine::class => OpensearchSearchEngine::class,
        SearchClient::class => SdkClient::class,
        IndexCatalog::class => SdkClient::class,
        IndexingClient::class => SdkClient::class,
        IndexManagementClient::class => SdkIndexManagementClient::class,
        IndexDefinitionReader::class => AttributeIndexDefinitionReader::class,
        IndexDocumentSourceResolver::class => LaravelIndexDocumentSourceResolver::class,
        IndexReindexLock::class => LaravelIndexReindexLock::class,
        IndexReindexRequestRecorder::class => LaravelIndexReindexRequestRecorder::class,
        ResourceQueryBuilderResolver::class => LaravelResourceQueryBuilderResolver::class,
    ];

    protected ?array $configs = ['config/opensearch.php'];

    protected array $tags = [
        IndexMappingBuilder::TAG => [TextFieldMappingBuilder::class],
        IndexStatusResolver::TAG => [IndexExistenceCheck::class],
    ];

    protected array $consoleCommands = [
        ListIndicesCommand::class,
        ReindexIndicesCommand::class,
    ];

    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        parent::register();

        $this->app->scoped(
            Client::class,
            static fn (Container $app): Client => $app->make(SdkClientFactory::class)->create(),
        );

        $this->app->when(IndexMappingBuilder::class)
            ->needs('$fieldBuilders')
            ->giveTagged(IndexMappingBuilder::TAG);

        $this->app->when(IndexStatusResolver::class)
            ->needs('$checks')
            ->giveTagged(IndexStatusResolver::TAG);
    }
}
