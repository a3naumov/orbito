<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Domain\Project\ValueObject;

use Orbito\Core\Project\Domain\Project\Exception\InvalidProjectKey;

final readonly class ProjectKey
{
    private function __construct(
        private string $value,
    ) {
    }

    /**
     * @throws InvalidProjectKey
     */
    public static function fromString(string $value): self
    {
        $value = strtoupper(trim($value, " \t\n\r\v\f"));

        if (1 !== preg_match('/\A[A-Z][A-Z0-9]{1,9}\z/', $value)) {
            throw new InvalidProjectKey('Project key must use 2 to 10 letters and digits and start with a letter.');
        }

        return new self(value: $value);
    }

    public function toString(): string
    {
        return $this->value;
    }
}
