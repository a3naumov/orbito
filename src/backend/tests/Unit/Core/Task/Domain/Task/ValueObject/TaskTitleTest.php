<?php

declare(strict_types=1);

namespace App\Tests\Unit\Core\Task\Domain\Task\ValueObject;

use App\Core\Task\Domain\Task\Exception\TaskTitleCannotBeBlank;
use App\Core\Task\Domain\Task\ValueObject\TaskTitle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[CoversClass(TaskTitle::class)]
final class TaskTitleTest extends TestCase
{
    #[Test]
    #[TestWith(['  Write  tests  ', 'Write  tests'], 'inner spaces')]
    #[TestWith(["\tTask\u{00A0}", 'Task'], 'Unicode whitespace')]
    #[TestWith(['0', '0'], 'zero as a title')]
    public function trimsOnlySurroundingWhitespace(string $input, string $expected): void
    {
        $title = new TaskTitle($input);

        self::assertSame($expected, $title->value);
    }

    #[Test]
    #[TestWith([''], 'empty string')]
    #[TestWith(['   '], 'spaces')]
    #[TestWith(["\t\n\u{00A0}"], 'mixed whitespace')]
    public function rejectsBlankTitles(string $input): void
    {
        $this->expectException(TaskTitleCannotBeBlank::class);

        new TaskTitle($input);
    }
}
