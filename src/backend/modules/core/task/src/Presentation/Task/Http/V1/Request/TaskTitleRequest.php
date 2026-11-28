<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Presentation\Task\Http\V1\Request;

use Illuminate\Foundation\Http\FormRequest;

final class TaskTitleRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string'],
        ];
    }

    /**
     * @throws \LogicException if the validated title is not a string
     */
    public function validatedTitle(): string
    {
        $title = $this->validated('title');

        if (!is_string($title)) {
            throw new \LogicException('Expected the validated task title to be a string.');
        }

        return $title;
    }
}
