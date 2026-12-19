<?php

declare(strict_types=1);

namespace App\Core\Task\Domain\Task\ValueObject;

use App\Core\Task\Domain\Task\Exception\TaskTitleCannotBeBlank;

final readonly class TaskTitle
{
    public string $value;

    /**
     * @throws TaskTitleCannotBeBlank
     */
    public function __construct(string $value)
    {
        $value = mb_trim($value);

        if ('' === $value) {
            throw new TaskTitleCannotBeBlank();
        }

        $this->value = $value;
    }
}
