<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiDocumentation\Infrastructure\Documentation\Adapter\Scramble\OperationTransformer;

use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;
use Illuminate\Config\Repository;

final readonly class DescribeTaskProjectHeader implements OperationTransformer
{
    public function __construct(
        private Repository $config,
    ) {
    }

    /**
     * @throws \InvalidArgumentException if the configured header has an unexpected type
     */
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        if ('api.tasks.store' !== $routeInfo->route->getName()) {
            return;
        }

        $operation->addParameters([
            Parameter::make($this->config->string('task.project_header'), 'header')
                ->required(true)
                ->setSchema(Schema::fromType(new StringType()->format('uuid'))),
        ]);
    }
}
