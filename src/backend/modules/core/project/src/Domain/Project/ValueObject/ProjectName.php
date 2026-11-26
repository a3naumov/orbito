<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Domain\Project\ValueObject;

use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectName;

final readonly class ProjectName
{
    private const int MAX_LENGTH = 255;

    private function __construct(
        private string $value,
    ) {
    }

    /**
     * @throws InvalidProjectName
     */
    public static function fromString(string $value): self
    {
        $value = trim($value, " \t\n\r\v\f");

        if (
            $value === ''
            || str_contains($value, "\0")
            || !mb_check_encoding($value, 'UTF-8')
            || mb_strlen($value, 'UTF-8') > self::MAX_LENGTH
        ) {
            throw new InvalidProjectName(
                'Project name must contain 1 to '.self::MAX_LENGTH.' UTF-8 characters and no null bytes.',
            );
        }

        return new self(value: $value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
