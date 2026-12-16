<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Project\Domain\Project\ValueObject;

use App\Core\Project\Domain\Project\Exception\ProjectNameCannotBeBlank;
use App\Core\Project\Domain\Project\ValueObject\ProjectName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProjectName::class)]
final class ProjectNameTest extends TestCase
{
    #[Test]
    #[TestWith(['  Orbito  Board  ', 'Orbito  Board'], 'inner spaces')]
    #[TestWith(["\tProject\u{00A0}", 'Project'], 'Unicode whitespace')]
    #[TestWith(['0', '0'], 'zero as a name')]
    public function trimsOnlySurroundingWhitespace(string $input, string $expected): void
    {
        $name = new ProjectName($input);

        self::assertSame($expected, $name->value);
    }

    #[Test]
    #[TestWith([''], 'empty string')]
    #[TestWith(['   '], 'spaces')]
    #[TestWith(["\t\n\u{00A0}"], 'mixed whitespace')]
    public function rejectsBlankNames(string $input): void
    {
        $this->expectException(ProjectNameCannotBeBlank::class);

        new ProjectName($input);
    }
}
