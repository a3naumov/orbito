<?php

declare(strict_types=1);

namespace App\Core\Project\Presentation\Project\Http\Api\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RenameProjectRequest
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'mb_trim')]
        public string $name,
    ) {
    }
}
