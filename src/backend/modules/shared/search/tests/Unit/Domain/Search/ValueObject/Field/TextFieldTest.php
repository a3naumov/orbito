<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Domain\Search\ValueObject\Field;

use Orbito\Shared\Search\Domain\Search\ValueObject\Field\KeywordField;
use Orbito\Shared\Search\Domain\Search\ValueObject\Field\TextField;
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
