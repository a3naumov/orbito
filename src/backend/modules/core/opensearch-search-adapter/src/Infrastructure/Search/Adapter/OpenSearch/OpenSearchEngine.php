<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Infrastructure\Search\Adapter\OpenSearch;

use Illuminate\Support\Arr;
use OpenSearch\Client;
use OpenSearch\Exception\BadRequestHttpException;
use OpenSearch\Exception\ConflictHttpException;
use OpenSearch\Exception\HttpException;
use OpenSearch\Exception\NotFoundHttpException;
use Orbito\Core\OpenSearchSearchAdapter\Application\Search\Contract\SearchEngine;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Indexing\ValueObject\SearchDocumentVersion;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\SearchField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\TextField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\MatchMode;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchQuery;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\SearchResult;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\TextMatch;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;

final class OpenSearchEngine implements SearchEngine
{
    private ?Client $client = null;

    public function __construct(
        private readonly OpenSearchClientFactory $factory,
    ) {
    }

    /**
     * @param list<SearchField> $fields
     */
    public function ensureIndex(string $index, array $fields): void
    {
        try {
            $indices = $this->client()->indices();

            if ($indices->exists(['index' => $index])) {
                return;
            }

            $indices->create([
                'index' => $index,
                'body' => [
                    'settings' => ['index' => ['max_result_window' => SearchQuery::MAX_RESULT_WINDOW]],
                    'mappings' => ['dynamic' => 'strict', 'properties' => $this->mappingProperties(fields: $fields)],
                ],
            ]);
        } catch (\Exception $exception) {
            if (
                $exception instanceof BadRequestHttpException
                && str_starts_with($exception->getMessage(), 'resource_already_exists_exception:')
            ) {
                return;
            }

            throw $this->failed(message: 'Could not ensure the OpenSearch index.', cause: $exception);
        }
    }

    public function documentVersion(string $index, string $id): ?SearchDocumentVersion
    {
        try {
            $response = $this->client()->get(['index' => $index, 'id' => $id, '_source' => false]);
        } catch (\Exception $exception) {
            if ($exception instanceof NotFoundHttpException && !str_starts_with($exception->getMessage(), 'index_not_found_exception:')) {
                return null;
            }

            throw $this->failed(message: 'Could not read the OpenSearch document version.', cause: $exception);
        }

        if (!is_int($sequence = $response['_seq_no'] ?? null) || !is_int($term = $response['_primary_term'] ?? null)) {
            throw new SearchFailed(message: 'OpenSearch returned an incomplete document version.');
        }

        return new SearchDocumentVersion(sequenceNumber: $sequence, primaryTerm: $term);
    }

    public function put(string $index, string $id, ?SearchDocumentVersion $version, array $fields): bool
    {
        $condition = null === $version
            ? ['op_type' => 'create']
            : ['if_seq_no' => $version->sequenceNumber, 'if_primary_term' => $version->primaryTerm];

        try {
            $this->client()->index([
                'index' => $index,
                'id' => $id,
                'body' => $fields,
            ] + $condition);

            return true;
        } catch (\Exception $exception) {
            if ($exception instanceof ConflictHttpException) {
                return false;
            }

            throw $this->failed(message: 'Could not write the OpenSearch document.', cause: $exception);
        }
    }

    public function search(string $index, SearchQuery $query): SearchResult
    {
        if (!SearchQuery::fitsWindow(pagination: $query->pagination)) {
            throw new SearchFailed(message: 'The requested page exceeds the search result window.');
        }

        try {
            $response = $this->client()->search([
                'index' => $index,
                'allow_partial_search_results' => false,
                'body' => $this->searchBody(query: $query),
            ]);
        } catch (\Exception $exception) {
            throw $this->failed(message: 'Could not search the OpenSearch index.', cause: $exception);
        }

        return $this->searchResult(response: $response);
    }

    /**
     * @param list<SearchField> $fields
     *
     * @return array<string, array<string, mixed>>
     */
    private function mappingProperties(array $fields): array
    {
        $properties = [];

        foreach ($fields as $field) {
            $mapping = ['type' => $field->type()->value];

            if ($field instanceof TextField && [] !== $field->subfields) {
                $mapping['fields'] = $this->mappingProperties(fields: $field->subfields);
            }

            $properties[$field->name()] = $mapping;
        }

        return $properties;
    }

    /**
     * @return array<string, mixed>
     */
    private function searchBody(SearchQuery $query): array
    {
        $filters = [];

        foreach ($query->filters as $field => $value) {
            $filters[] = ['term' => [$field => $value]];
        }

        $sort = [];

        foreach ($query->order as $criterion) {
            $sort[] = [$criterion->field => $criterion->direction->value];
        }

        return [
            'from' => ($query->pagination->page - 1) * $query->pagination->perPage,
            'size' => $query->pagination->perPage,
            '_source' => false,
            'track_total_hits' => true,
            'sort' => $sort,
            'query' => [
                'bool' => [
                    'filter' => $filters,
                    'should' => array_map($this->matchClause(...), $query->matches),
                    'minimum_should_match' => 1,
                ],
            ],
        ];
    }

    /**
     * @throws SearchFailed
     */
    private function searchResult(mixed $response): SearchResult
    {
        if (!is_array($response)) {
            throw new SearchFailed(message: 'OpenSearch returned incomplete search results.');
        }

        $total = Arr::get($response, 'hits.total.value');
        $hits = Arr::get($response, 'hits.hits');

        if (
            !is_int($total)
            || $total < 0
            || !is_array($hits)
            || 'eq' !== Arr::get($response, 'hits.total.relation')
            || false !== ($response['timed_out'] ?? null)
        ) {
            throw new SearchFailed(message: 'OpenSearch returned incomplete search results.');
        }

        $ids = [];

        foreach ($hits as $hit) {
            if (!is_array($hit) || !is_string($hit['_id'] ?? null)) {
                throw new SearchFailed(message: 'OpenSearch returned a hit without an identifier.');
            }

            $ids[] = $hit['_id'];
        }

        return new SearchResult(ids: $ids, total: $total);
    }

    /**
     * @return array<string, mixed>
     */
    private function matchClause(TextMatch $match): array
    {
        $textOptions = ['query' => $match->text, 'operator' => 'and', 'boost' => $match->boost];
        $termOptions = ['value' => $match->text, 'boost' => $match->boost];

        return match ($match->mode) {
            MatchMode::Words => ['match' => [$match->field => $textOptions]],
            MatchMode::LastWordPrefix => ['match_bool_prefix' => [$match->field => $textOptions]],
            MatchMode::Exact => ['term' => [$match->field => $termOptions]],
            MatchMode::Prefix => ['prefix' => [$match->field => $termOptions]],
        };
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function client(): Client
    {
        return $this->client ??= $this->factory->create();
    }

    private function failed(string $message, \Exception $cause): SearchFailed
    {
        if ($cause instanceof HttpException) {
            $message .= ' OpenSearch returned HTTP '.$cause->getStatusCode().'.';
        }

        return new SearchFailed(message: $message, previous: $cause);
    }
}
