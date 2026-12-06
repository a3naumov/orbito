<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Presentation\Project\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

final class ProjectDetailsRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string'],
            'key' => ['required', 'string'],
            'description' => ['nullable', 'string'],
        ];
    }

    /**
     * @return array{name: string, key: string, description: string|null}
     *
     * @throws \LogicException
     */
    public function details(): array
    {
        $name = $this->validated('name');
        $key = $this->validated('key');
        $description = $this->validated('description');

        if (!is_string($name) || !is_string($key) || (null !== $description && !is_string($description))) {
            throw new \LogicException('Expected validated project details.');
        }

        return ['name' => $name, 'key' => $key, 'description' => $description];
    }
}
