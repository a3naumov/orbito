<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Presentation\Project\Http\V1\Request;

use Illuminate\Foundation\Http\FormRequest;

final class ProjectNameRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
        ];
    }

    /**
     * @throws \LogicException if the validated name is not a string
     */
    public function validatedName(): string
    {
        $name = $this->validated('name');

        if (!is_string($name)) {
            throw new \LogicException('Expected the validated project name to be a string.');
        }

        return $name;
    }
}
