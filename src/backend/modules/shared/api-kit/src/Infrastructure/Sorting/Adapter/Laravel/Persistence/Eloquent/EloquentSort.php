<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Infrastructure\Sorting\Adapter\Laravel\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Orbito\Shared\ApiKit\Domain\Sorting\Exception\InvalidSort;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;

final readonly class EloquentSort
{
    /**
     * @template TModel of Model
     *
     * @param Builder<TModel>       $query
     * @param array<string, string> $columns
     *
     * @throws \InvalidArgumentException
     */
    public function apply(Builder $query, SortParameters $sorting, array $columns): void
    {
        foreach ($sorting->criteria as $criterion) {
            $column = $columns[$criterion->field] ?? throw new InvalidSort(message: 'No column is mapped for the requested sort field.');
            $query->orderBy($column, $criterion->direction->value);
        }
    }
}
