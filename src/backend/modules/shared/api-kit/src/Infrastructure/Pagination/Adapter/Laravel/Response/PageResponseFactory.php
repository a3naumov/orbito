<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Infrastructure\Pagination\Adapter\Laravel\Response;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\Page;

final readonly class PageResponseFactory
{
    /**
     * @template T
     *
     * @param Page<T>                   $page
     * @param callable(T): JsonResource $resource
     *
     * @throws \InvalidArgumentException
     */
    public function make(Page $page, Request $request, callable $resource): JsonResponse
    {
        return new JsonResponse([
            'data' => array_map(static fn ($item): array => $resource($item)->resolve($request), $page->items),
            'meta' => [
                'current_page' => $page->parameters->page,
                'per_page' => $page->parameters->perPage,
                'total' => $page->total,
                'last_page' => $page->lastPage(),
            ],
        ]);
    }
}
