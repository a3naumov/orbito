<?php

declare(strict_types=1);

namespace App\Shared\Identifier\Domain\Uuid\Exception;

final class InvalidUuidV7 extends AbstractUuidException
{
    public function __construct()
    {
        parent::__construct('Expected a valid UUIDv7.');
    }
}
