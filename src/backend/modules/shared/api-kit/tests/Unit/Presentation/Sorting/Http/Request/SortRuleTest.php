<?php

declare(strict_types=1);

namespace Orbito\Shared\ApiKit\Tests\Unit\Presentation\Sorting\Http\Request;

use Orbito\Shared\ApiKit\Domain\Sorting\Exception\InvalidSort;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortCriterion;
use Orbito\Shared\ApiKit\Domain\Sorting\ValueObject\SortDirection;
use Orbito\Shared\ApiKit\Presentation\Sorting\Http\Request\SortRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SortRuleTest extends TestCase
{
    public function testParsesCriteriaInPriorityOrder(): void
    {
        $rule = new SortRule(allowedFields: ['rank', 'label']);

        self::assertEquals([
            new SortCriterion(field: 'label', direction: SortDirection::Ascending),
            new SortCriterion(field: 'rank', direction: SortDirection::Descending),
        ], $rule->parameters(value: 'label,-rank')->criteria);
    }

    public function testUsesAnEmptyListWhenSortIsOmitted(): void
    {
        $rule = new SortRule(allowedFields: ['label']);

        self::assertSame([], $rule->parameters(value: null)->criteria);
    }

    #[DataProvider('invalidValues')]
    public function testRejectsInvalidCriteria(string $value): void
    {
        $rule = new SortRule(allowedFields: ['rank', 'label']);

        $this->expectException(InvalidSort::class);
        $rule->parameters(value: $value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidValues(): iterable
    {
        yield 'empty value' => [''];
        yield 'unknown field' => ['name'];
        yield 'duplicate field' => ['label,-label'];
        yield 'empty term' => ['label,,rank'];
        yield 'multiple prefixes' => ['--rank'];
    }
}
