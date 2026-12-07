<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Search\Http\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;
use Orbito\Shared\ApiKit\Domain\Pagination\ValueObject\PageParameters;
use Orbito\Shared\ApiKit\Domain\Sorting\Exception\InvalidSort;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortParameters;
use Orbito\Shared\ApiKit\Presentation\Pagination\Http\Request\PaginationRequest;
use Orbito\Shared\ApiKit\Presentation\Sorting\Http\Request\SortRule;
use Orbito\Shared\Search\Application\Search\SearchProviders;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchQuery;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

final class SearchRequest extends PaginationRequest
{
    private ?SortParameters $sorting = null;

    /**
     * @return array<string, mixed>
     *
     * @throws BadRequestException
     * @throws BadRequestHttpException
     * @throws UnsupportedMediaTypeHttpException
     */
    public function validationData(): array
    {
        $type = $this->headers->get('Content-Type');

        if (null === $type || '' === trim($type)) {
            throw new BadRequestHttpException('A Content-Type header is required.');
        }

        if ('application/json' !== strtolower(trim(explode(';', $type, 2)[0]))) {
            throw new UnsupportedMediaTypeHttpException(headers: ['Accept-Query' => 'application/json']);
        }

        try {
            $body = json_decode($this->getContent(), flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new BadRequestHttpException('The search body must be valid JSON.', $exception);
        }

        if (!$body instanceof \stdClass) {
            throw new BadRequestHttpException('The search body must be a JSON object.');
        }

        return $this->json()->all();
    }

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            // The registered resource type to search.
            //
            // @example projects
            'type' => ['required', 'string'],
            // Search text for the selected resource type.
            //
            // @example atlas
            'q' => ['required', 'string', 'max:255'],
            ...parent::rules(),
            // Comma-separated fields supported by the selected type, with a leading minus for descending order.
            //
            // @example name,-key
            'sort' => ['bail', 'filled', 'string'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $this->validateProviderAndSorting(validator: $validator);
            $this->validateWindow(validator: $validator);
        });
    }

    /**
     * @throws \LogicException
     */
    public function resource(): string
    {
        $resource = $this->validated('type');

        if (!is_string($resource)) {
            throw new \LogicException('Expected the validated search resource to be a string.');
        }

        return $resource;
    }

    /**
     * @throws \LogicException
     */
    public function sorting(): SortParameters
    {
        return $this->sorting ?? throw new \LogicException('Expected validated search sorting.');
    }

    /**
     * @throws \LogicException
     */
    public function text(): string
    {
        $text = $this->validated('q');

        if (!is_string($text)) {
            throw new \LogicException('Expected the validated search text to be a string.');
        }

        return $text;
    }

    /**
     * @throws SearchFailed
     */
    private function validateProviderAndSorting(Validator $validator): void
    {
        $data = $validator->getData();
        $resource = $data['type'] ?? null;

        if (!is_string($resource) || $validator->errors()->has('type')) {
            return;
        }

        $registration = app(SearchProviders::class)->find(resource: $resource);

        if (null === $registration) {
            $validator->errors()->add('type', 'The selected search type is invalid.');

            return;
        }

        if ($validator->errors()->has('sort')) {
            return;
        }

        $sort = $data['sort'] ?? null;

        if (null === $sort) {
            $this->sorting = new SortParameters();

            return;
        }

        if (is_string($sort)) {
            $rule = new SortRule(allowedFields: $registration->index()->sortFieldNames());

            try {
                $this->sorting = $rule->parameters(value: $sort);
            } catch (InvalidSort $exception) {
                $validator->errors()->add('sort', str_replace(':attribute', 'sort', $exception->getMessage()));
            }
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function validateWindow(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['page', 'per_page'])) {
            return;
        }

        $data = $validator->getData();
        $page = filter_var($data['page'] ?? PageParameters::DEFAULT_PAGE, \FILTER_VALIDATE_INT);
        $perPage = filter_var($data['per_page'] ?? PageParameters::DEFAULT_PER_PAGE, \FILTER_VALIDATE_INT);

        if (false !== $page && false !== $perPage && !SearchQuery::fitsWindow(pagination: new PageParameters(page: $page, perPage: $perPage))) {
            $validator->errors()->add('page', 'The requested page exceeds the first 10,000 search results.');
        }
    }
}
