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
}
