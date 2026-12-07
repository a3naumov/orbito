<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Search\Http\Presenter;

use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

final class SearchResourcePresenters
{
    /**
     * @var array<string, \Closure(object): JsonResource>
     */
    private array $presenters = [];

    /**
     * @template TData of object
     *
     * @param class-string<TData>           $dataClass
     * @param \Closure(TData): JsonResource $present
     *
     * @throws \LogicException
     */
    public function register(string $resource, string $dataClass, \Closure $present): void
    {
        if (isset($this->presenters[$resource])) {
            throw new \LogicException('Duplicate search resource presenter: '.$resource);
        }

        $this->presenters[$resource] = static function (object $data) use ($resource, $dataClass, $present): JsonResource {
            if (!$data instanceof $dataClass) {
                throw new SearchFailed(message: 'Expected '.$dataClass.' for the '.$resource.' HTTP presenter.');
            }

            return $present($data);
        };
    }

    /**
     * @return \Closure(object): JsonResource
     *
     * @throws SearchFailed
     */
    public function get(string $resource): \Closure
    {
        return $this->presenters[$resource]
            ?? throw new SearchFailed(message: 'No HTTP presenter is registered for '.$resource.'.');
    }
}
