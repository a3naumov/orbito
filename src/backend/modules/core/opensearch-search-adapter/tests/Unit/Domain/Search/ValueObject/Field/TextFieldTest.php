<?php

declare(strict_types=1);

namespace Orbito\Core\OpenSearchSearchAdapter\Tests\Unit\Domain\Search\ValueObject\Field;

use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Core\OpenSearchSearchAdapter\Domain\Search\ValueObject\Field\TextField;
use PHPUnit\Framework\TestCase;

final class TextFieldTest extends TestCase
{
    public function testRejectsRepeatedSubfieldNames(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Subfield names must be unique within search field title.');

        new TextField(name: 'title', subfields: [new KeywordField(name: 'keyword'), new KeywordField(name: 'keyword')]);
    }
}
