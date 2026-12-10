<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\OpenSearchClient;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Engine\OpensearchSearchEngine;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\IndexDefinitionReader\AttributeIndexDefinitionReader;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\Field\TextFieldMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\IndexMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\Adapter\OpenSearch\Client\SdkClient;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;
use Orbito\Shared\Search\Application\Search\Contract\SearchEngine;

final class SearchAdapterOpenSearchServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        SearchEngine::class => OpensearchSearchEngine::class,
        OpenSearchClient::class => SdkClient::class,
        IndexDefinitionReader::class => AttributeIndexDefinitionReader::class,
    ];

    protected ?array $configs = ['config/opensearch.php'];

    protected array $tags = [
        IndexMappingBuilder::TAG => [TextFieldMappingBuilder::class],
    ];

    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        parent::register();

        $this->app->when(IndexMappingBuilder::class)
            ->needs('$fieldBuilders')
            ->giveTagged(IndexMappingBuilder::TAG);
    }
}
