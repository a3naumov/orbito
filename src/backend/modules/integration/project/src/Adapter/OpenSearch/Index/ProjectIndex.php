<?php

declare(strict_types=1);

namespace Orbito\Integration\Project\Adapter\OpenSearch\Index;

use Orbito\Core\Project\Domain\Project\ValueObject\ProjectSortField;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Field;
use Orbito\Core\SearchAdapterOpenSearch\Application\Search\Index\Definition\Attribute\Index;
use Orbito\Core\SearchAdapterOpenSearch\Domain\Search\ValueObject\Index\FieldType;

#[Index(name: 'projects')]
final readonly class ProjectIndex
{
    public const string USER_ID_FIELD = 'user_id';

    public function __construct(
        #[Field(name: 'name', type: FieldType::Text, searchable: true, sortKey: ProjectSortField::Name->value)]
        public string $name,

        #[Field(name: 'key', type: FieldType::Keyword, searchable: true, sortKey: ProjectSortField::Key->value)]
        public string $key,

        #[Field(name: 'description', type: FieldType::Text, searchable: true)]
        public ?string $description,

        #[Field(name: self::USER_ID_FIELD, type: FieldType::Keyword)]
        public string $userId,
    ) {
    }
}
