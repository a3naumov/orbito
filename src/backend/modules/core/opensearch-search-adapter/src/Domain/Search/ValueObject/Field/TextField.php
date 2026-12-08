<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field;

final readonly class TextField implements SearchField
{
    /**
     * @param list<KeywordField> $subfields
     *
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private string $name,
        public array $subfields = [],
    ) {
        $names = array_map(static fn (KeywordField $subfield): string => $subfield->name(), $subfields);

        if (count($names) !== count(array_unique($names))) {
            throw new \InvalidArgumentException('Subfield names must be unique within search field '.$name.'.');
        }
    }

    public function name(): string
    {
        return $this->name;
    }

    public function type(): SearchFieldType
    {
        return SearchFieldType::Text;
    }
}
