<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Application\Search;

final class SearchProviders
{
    /**
     * @var array<string, SearchResourceRegistration>
     */
    private array $providers = [];

    /**
     * @throws \LogicException
     */
    public function register(string $resource, SearchResourceRegistration $registration): void
    {
        if (!preg_match('/\A[a-z][a-z0-9_-]*\z/', $resource) || isset($this->providers[$resource])) {
            throw new \LogicException('Invalid or duplicate search resource: '.$resource);
        }

        $this->providers[$resource] = $registration;
    }

    public function find(string $resource): ?SearchResourceRegistration
    {
        return $this->providers[$resource] ?? null;
    }
}
