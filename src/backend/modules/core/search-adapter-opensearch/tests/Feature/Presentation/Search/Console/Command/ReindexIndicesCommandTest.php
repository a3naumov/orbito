<?php

declare(strict_types=1);

namespace Orbito\Core\SearchAdapterOpenSearch\Tests\Feature\Presentation\Search\Console\Command;

use Illuminate\Foundation\Testing\TestCase;

final class ReindexIndicesCommandTest extends TestCase
{
    private const string COMMAND = 'opensearch:indices:reindex';

    public function testAcceptsAnInvocationWithoutResources(): void
    {
        $this->artisan(self::COMMAND)
            ->doesntExpectOutput()
            ->assertSuccessful();
    }

    public function testAcceptsCommaSeparatedResourceTypes(): void
    {
        $this->artisan(self::COMMAND, ['resources' => 'projects,tasks'])
            ->doesntExpectOutput()
            ->assertSuccessful();
    }
}
