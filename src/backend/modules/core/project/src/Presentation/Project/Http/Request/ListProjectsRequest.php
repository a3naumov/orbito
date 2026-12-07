<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Presentation\Project\Http\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectSortField;
use Orbito\Shared\ApiKit\Domain\Sorting\Exception\InvalidSort;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\ApiKit\Presentation\Pagination\Http\Request\PaginationRequest;
use Orbito\Shared\ApiKit\Presentation\Sorting\Http\Request\SortRule;

final class ListProjectsRequest extends PaginationRequest
{
    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Comma-separated fields in priority order. Use name or key, with a leading minus
            // for descending order. Defaults to identifier order.
            //
            // @example name,-key
            'sort' => $this->sortRule()->rules(),
        ];
    }

    /**
     * @throws InvalidSort
     * @throws \LogicException if the validated sort parameter is not a string
     */
    public function sorting(): SortParameters
    {
        $value = $this->validated('sort');

        if (null !== $value && !is_string($value)) {
            throw new \LogicException('Expected the validated sort parameter to be a string.');
        }

        return $this->sortRule()->parameters(value: $value);
    }

    private function sortRule(): SortRule
    {
        return new SortRule(allowedFields: array_column(ProjectSortField::cases(), 'value'));
    }
}
