<?php

declare(strict_types=1);

namespace Orbito\Shared\Search\Tests\Unit\Presentation\Search\Http\Presenter;

use Illuminate\Http\Resources\Json\JsonResource;
use Orbito\Shared\Search\Domain\Search\Exception\SearchFailed;
use Orbito\Shared\Search\Presentation\Search\Http\Presenter\SearchResourcePresenters;
use PHPUnit\Framework\TestCase;

final class SearchResourcePresentersTest extends TestCase
{
    public function testRejectsMismatchedDataBeforeCallingThePresenter(): void
    {
        $presenters = new SearchResourcePresenters();
        $presenters->register(
            resource: 'notes',
            dataClass: \stdClass::class,
            present: static fn (\stdClass $data): JsonResource => new JsonResource($data),
        );
        $present = $presenters->get(resource: 'notes');

        $this->expectException(SearchFailed::class);
        $this->expectExceptionMessage('Expected stdClass for the notes HTTP presenter.');

        $present(new \ArrayObject());
    }
}
