<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Presentation\Search\Console\Command;

use Illuminate\Console\Command;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Data\Model\IndexSummary;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\UseCase\ListIndices\ListIndicesHandler;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\UseCase\ListIndices\ListIndicesQuery;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\InvalidIndexDefinition;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\Exception\OperationFailed;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\IndexStatus;

final class ListIndicesCommand extends Command
{
    protected $signature = 'opensearch:indices:list';

    protected $description = 'List Orbito OpenSearch resources, indices, and readiness status';

    public function handle(ListIndicesHandler $indices): int
    {
        try {
            $list = $indices->handle(query: new ListIndicesQuery());
        } catch (InvalidIndexDefinition|OperationFailed $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ([] === $list) {
            $this->info('No indices found.');

            return self::SUCCESS;
        }

        $this->table(['Resource', 'Index', 'Status'], array_map(
            static fn (IndexSummary $index): array => [
                $index->resource,
                $index->name,
                sprintf('<fg=%s>%s</>', self::statusColor(status: $index->status), $index->status->label()),
            ],
            $list,
        ));

        return self::SUCCESS;
    }

    private static function statusColor(IndexStatus $status): string
    {
        return match ($status) {
            IndexStatus::NotCreated => 'red',
            default => 'green',
        };
    }
}
