<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Presentation\Search\Http\Request;

use Illuminate\Contracts\Validation\ValidationRule;
use Orbito\Shared\ApiKit\Presentation\Pagination\Http\Request\PaginationRequest;
use Orbito\Shared\ApiKit\Presentation\Sorting\Http\Rule\SortRule;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

final class SearchRequest extends PaginationRequest
{
    /**
     * @return array<string, mixed>
     *
     * @throws BadRequestException
     * @throws BadRequestHttpException
     * @throws UnsupportedMediaTypeHttpException
     */
    public function validationData(): array
    {
        $contentType = $this->headers->get('Content-Type');

        if (null === $contentType || '' === trim($contentType)) {
            throw new BadRequestHttpException('A Content-Type header is required.');
        }

        if ('application/json' !== strtolower(trim(explode(';', $contentType, 2)[0]))) {
            throw new UnsupportedMediaTypeHttpException(headers: ['Accept-Query' => 'application/json']);
        }

        if (!json_decode($this->getContent()) instanceof \stdClass) {
            throw new BadRequestHttpException('The search body must be a valid JSON object.');
        }

        return $this->json()->all();
    }

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Optional search text.
            //
            // @example atlas
            'query' => ['sometimes', 'required', 'string'],
            // Comma-separated fields in priority order. A leading minus means descending order.
            //
            // @example name,-key
            'sort' => new SortRule(allowedFields: null)->rules(),
        ];
    }
}
