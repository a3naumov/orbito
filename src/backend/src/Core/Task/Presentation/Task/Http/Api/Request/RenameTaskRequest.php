<?php

declare(strict_types=1);

namespace App\Core\Task\Presentation\Task\Http\Api\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class RenameTaskRequest
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'mb_trim')]
        public string $title,
    ) {
    }
}
