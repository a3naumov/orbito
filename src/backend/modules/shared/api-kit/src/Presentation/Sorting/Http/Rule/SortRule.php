<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Presentation\Sorting\Http\Rule;

use Illuminate\Contracts\Validation\ValidationRule;
use Orbito\Shared\ApiKit\Domain\Sorting\Exception\InvalidSort;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;

final readonly class SortRule implements ValidationRule
{
    /**
     * @param list<string>|null $allowedFields Pass null to validate the syntax without a list of supported fields
     */
    public function __construct(
        private ?array $allowedFields,
    ) {
    }

    /**
     * @return list<string|ValidationRule>
     */
    public function rules(): array
    {
        return ['bail', 'filled', 'string', $this];
    }

    public function validate(string $attribute, mixed $value, \Closure $fail): void
    {
        if (!is_string($value)) {
            $fail('The :attribute field must be a string.');

            return;
        }

        try {
            $this->parameters(value: $value);
        } catch (InvalidSort $exception) {
            $fail($exception->getMessage());
        }
    }

    /**
     * @throws InvalidSort
     */
    public function parameters(?string $value): SortParameters
    {
        if (null === $value) {
            return new SortParameters();
        }

        $criteria = [];
        $seen = [];

        foreach (explode(',', $value) as $term) {
            $descending = str_starts_with($term, '-');
            $field = $descending ? substr($term, 1) : $term;
            $validField = null === $this->allowedFields
                ? 1 === preg_match('/\A[^\s-]\S*\z/u', $field)
                : in_array($field, $this->allowedFields, true);

            if (!$validField) {
                throw new InvalidSort(message: 'The :attribute field must use supported sort fields.');
            }

            if (isset($seen[$field])) {
                throw new InvalidSort(message: 'The :attribute field must list each sort field only once.');
            }

            $seen[$field] = true;
            $criteria[] = new SortCriterion(
                field: $field,
                direction: $descending ? SortDirection::Descending : SortDirection::Ascending,
            );
        }

        return new SortParameters(criteria: $criteria);
    }
}
