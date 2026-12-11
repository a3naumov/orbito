<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Client;

use OpenSearch\Client;
use OpenSearch\Exception\NotFoundHttpException;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexCatalog;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Client\IndexManagementClient;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Index\Mapping\IndexMappingBuilder;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Infrastructure\Search\OpenSearch\Index\IndexNameValidator;

final readonly class SdkIndexManagementClient implements IndexManagementClient
{
    public function __construct(
        private Client $client,
        private IndexMappingBuilder $mappingBuilder,
        private IndexCatalog $indexCatalog,
        private IndexNameValidator $indexNameValidator,
    ) {
    }

    /**
     * @throws OperationFailed
     */
    public function create(string $index, IndexDefinition $definition): void
    {
        $this->indexNameValidator->validate(name: $index, kind: 'index');
        $mappings = $this->mappingBuilder->build(definition: $definition);

        try {
            $response = $this->client->indices()->create([
                'index' => $index,
                'body' => ['mappings' => $mappings],
            ]);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'Could not create OpenSearch index '.$index.'.', previous: $exception);
        }

        if (!is_array($response) || true !== ($response['acknowledged'] ?? null) || true !== ($response['shards_acknowledged'] ?? null)) {
            throw new OperationFailed(message: 'OpenSearch did not confirm creation and shard readiness for index '.$index.'.');
        }
    }

    /**
     * @throws OperationFailed
     */
    public function refresh(string $index): void
    {
        $this->indexNameValidator->validate(name: $index, kind: 'index');

        try {
            $response = $this->client->indices()->refresh([
                'index' => $index,
                'ignore_unavailable' => false,
                'allow_no_indices' => false,
            ]);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'Could not refresh OpenSearch index '.$index.'.', previous: $exception);
        }

        $shards = is_array($response) ? ($response['_shards'] ?? null) : null;
        $successful = is_array($shards) ? ($shards['successful'] ?? null) : null;

        if (!is_int($successful) || $successful <= 0 || 0 !== ($shards['failed'] ?? null)) {
            throw new OperationFailed(message: 'OpenSearch did not confirm a successful refresh for index '.$index.'.');
        }
    }

    /**
     * @throws OperationFailed
     */
    public function switchAlias(string $alias, string $targetIndex): void
    {
        $this->indexNameValidator->validate(name: $alias, kind: 'alias');
        $this->indexNameValidator->validate(name: $targetIndex, kind: 'index');

        $currentIndices = $this->aliasIndices(alias: $alias);

        if ([] === $currentIndices && $this->indexCatalog->exists(index: $alias)) {
            throw new OperationFailed(message: 'Cannot assign OpenSearch alias '.$alias.' because that name is already in use.');
        }

        $actions = [];

        foreach ($currentIndices as $index) {
            if ($index !== $targetIndex) {
                $actions[] = ['remove' => ['index' => $index, 'alias' => $alias, 'must_exist' => true]];
            }
        }

        if (!in_array($targetIndex, $currentIndices, true)) {
            $actions[] = ['add' => ['index' => $targetIndex, 'alias' => $alias]];
        }

        if ([] === $actions) {
            return;
        }

        try {
            $response = $this->client->indices()->updateAliases(['body' => ['actions' => $actions]]);
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'Could not switch OpenSearch alias '.$alias.' to index '.$targetIndex.'.', previous: $exception);
        }

        if (!is_array($response) || true !== ($response['acknowledged'] ?? null)) {
            throw new OperationFailed(message: 'OpenSearch did not confirm switching alias '.$alias.' to index '.$targetIndex.'.');
        }
    }

    /**
     * @return list<string>
     *
     * @throws OperationFailed
     */
    private function aliasIndices(string $alias): array
    {
        try {
            $response = $this->client->indices()->getAlias(['name' => $alias, 'expand_wildcards' => 'all']);
        } catch (NotFoundHttpException) {
            return [];
        } catch (\Throwable $exception) {
            throw new OperationFailed(message: 'Could not read OpenSearch alias '.$alias.'.', previous: $exception);
        }

        if (!is_array($response) || [] === $response) {
            throw new OperationFailed(message: 'Invalid OpenSearch response for alias '.$alias.'.');
        }

        $indices = [];

        foreach ($response as $index => $definition) {
            $aliases = is_array($definition) ? ($definition['aliases'] ?? null) : null;

            if (!is_array($aliases) || !is_array($aliases[$alias] ?? null)) {
                throw new OperationFailed(message: 'Invalid OpenSearch response for alias '.$alias.'.');
            }

            $this->indexNameValidator->validate(name: (string) $index, kind: 'index');
            $indices[] = (string) $index;
        }

        return $indices;
    }
}
