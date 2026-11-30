<?php

declare(strict_types=1);

namespace Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract;

use Throwable;

/**
 * @template TException of Throwable
 */
interface ExceptionMapper
{
    /**
     * @return \Closure(TException): \Throwable
     */
    public function mapping(): \Closure;
}
