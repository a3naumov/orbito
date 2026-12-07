<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Presentation\Pagination\Http\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;

class PaginationRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     *
     * @throws BadRequestException
     */
    public function validationData(): array
    {
        return $this->query->all();
    }

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.PageParameters::maximumPage()],
            'per_page' => ['sometimes', 'required', 'integer', 'min:1', 'max:'.PageParameters::MAX_PER_PAGE],
        ];
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \LogicException           if the validated pagination parameters are not integers
     */
    public function parameters(): PageParameters
    {
        $page = filter_var($this->validated('page', PageParameters::DEFAULT_PAGE), \FILTER_VALIDATE_INT);
        $perPage = filter_var($this->validated('per_page', PageParameters::DEFAULT_PER_PAGE), \FILTER_VALIDATE_INT);

        if (false === $page || false === $perPage) {
            throw new \LogicException('Expected the validated pagination parameters to be integers.');
        }

        return new PageParameters(page: $page, perPage: $perPage);
    }
}
