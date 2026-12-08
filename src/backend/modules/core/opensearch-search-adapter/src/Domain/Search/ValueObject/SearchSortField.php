<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject;

use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\BooleanField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\TextField;

final readonly class SearchSortField
{
    public string $name;

    /**
     * @throws \InvalidArgumentException
     */
    public function __construct(
        string|\BackedEnum $name,
        public KeywordField|BooleanField|TextField $field,
        public ?KeywordField $subfield = null,
    ) {
        $name = $name instanceof \BackedEnum ? $name->value : $name;

        if (!is_string($name)) {
            throw new \InvalidArgumentException('Sort field names must use a string or a string-backed enum.');
        }

        if ($field instanceof TextField) {
            if (!in_array($subfield, $field->subfields, true)) {
                throw new \InvalidArgumentException('Sorting by a text field requires one of its keyword subfields.');
            }
        } elseif (null !== $subfield) {
            throw new \InvalidArgumentException('Only text sort fields can specify a keyword subfield.');
        }

        $this->name = $name;
    }

    public function indexPath(): string
    {
        return null === $this->subfield
            ? $this->field->name()
            : $this->field->name().'.'.$this->subfield->name();
    }
}
