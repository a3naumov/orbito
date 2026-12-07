<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Application\Project\Search\Index;

use Orbito\Core\Project\Application\Project\Config\ProjectSearchConfig;
use Orbito\Core\Project\Domain\Project\ValueObject\ProjectSortField;
use Orbito\Shared\Search\Application\Search\Contract\SearchIndexDefinition;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\TextField;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchIndex;
use Orbito\Shared\Search\Domain\Search\ValueObject\SearchSortField;

final readonly class ProjectSearchIndex implements SearchIndexDefinition
{
    public const string RESOURCE = 'projects';

    public function __construct(
        private ProjectSearchConfig $config,
    ) {
    }

    /**
     * @throws SearchFailed
     */
    public function index(): SearchIndex
    {
        try {
            $nameKeyword = new KeywordField(name: 'keyword');
            $name = new TextField(name: 'name', subfields: [$nameKeyword]);
            $key = new KeywordField(name: 'key');

            return new SearchIndex(
                name: $this->config->indexName(),
                fields: [
                    new KeywordField(name: 'user_id'),
                    $name,
                    $key,
                    new TextField(name: 'description'),
                ],
                sortFields: [
                    new SearchSortField(name: ProjectSortField::Name, field: $name, subfield: $nameKeyword),
                    new SearchSortField(name: ProjectSortField::Key, field: $key),
                ],
            );
        } catch (\InvalidArgumentException $exception) {
            throw new SearchFailed(message: 'The project search index is misconfigured.', previous: $exception);
        }
    }
}
