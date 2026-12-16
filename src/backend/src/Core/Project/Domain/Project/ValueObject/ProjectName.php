<?php

declare(strict_types=1);

namespace App\Core\Project\Domain\Project\ValueObject;

use App\Core\Project\Domain\Project\Exception\ProjectNameCannotBeBlank;

final readonly class ProjectName
{
    public string $value;

    /**
     * @throws ProjectNameCannotBeBlank
     */
    public function __construct(string $value)
    {
        $value = mb_trim($value);

        if ('' === $value) {
            throw new ProjectNameCannotBeBlank();
        }

        $this->value = $value;
    }
}
