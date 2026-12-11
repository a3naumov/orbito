<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Tests\Feature\Application\Project\UseCase\ListActiveProjects;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Orbito\Core\Project\Application\Project\UseCase\ListActiveProjects\ListActiveProjectsHandler;
use Orbito\Core\Project\Application\Project\UseCase\ListActiveProjects\ListActiveProjectsQuery;

final class ListActiveProjectsHandlerTest extends TestCase
{
    use RefreshDatabase;

    private const string FIRST_PROJECT = '00000000-0000-4000-8000-000000000001';
    private const string SECOND_PROJECT = '00000000-0000-4000-8000-000000000002';
    private const string DELETED_PROJECT = '00000000-0000-4000-8000-000000000003';
    private const string LAST_PROJECT = '00000000-0000-4000-8000-000000000004';
    private const string FIRST_OWNER = '00000000-0000-4000-8000-000000000005';
    private const string SECOND_OWNER = '00000000-0000-4000-8000-000000000006';

    public function testReadsActiveProjectsAcrossBatchesInIdentifierOrder(): void
    {
        DB::table('projects')->insert([
            ['id' => self::LAST_PROJECT, 'name' => 'Last project', 'key' => 'LAST', 'user_id' => self::FIRST_OWNER, 'deleted_at' => null],
            ['id' => self::SECOND_PROJECT, 'name' => 'Second project', 'key' => 'SECOND', 'user_id' => self::SECOND_OWNER, 'deleted_at' => null],
            ['id' => self::DELETED_PROJECT, 'name' => 'Deleted project', 'key' => 'DELETED', 'user_id' => self::FIRST_OWNER, 'deleted_at' => '2026-01-01 00:00:00'],
            ['id' => self::FIRST_PROJECT, 'name' => 'First project', 'key' => 'FIRST', 'user_id' => self::FIRST_OWNER, 'deleted_at' => null],
        ]);
        $handler = $this->app->make(ListActiveProjectsHandler::class);

        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $projects = $handler->handle(query: new ListActiveProjectsQuery(batchSize: 2));
            self::assertSame([], DB::getQueryLog());

            $result = iterator_to_array($projects, preserve_keys: false);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        self::assertSame([self::FIRST_PROJECT, self::SECOND_PROJECT, self::LAST_PROJECT], array_column($result, 'id'));
        self::assertSame([self::FIRST_OWNER, self::SECOND_OWNER, self::FIRST_OWNER], array_column($result, 'userId'));
        self::assertCount(2, $queries);
        self::assertSame([self::SECOND_PROJECT], $queries[1]['bindings']);
    }

    public function testYieldsNoProjectsWhenTheTableIsEmpty(): void
    {
        $projects = $this->app->make(ListActiveProjectsHandler::class)->handle(query: new ListActiveProjectsQuery());

        self::assertSame([], iterator_to_array($projects, preserve_keys: false));
    }

    public function testRejectsANonPositiveBatchSize(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ListActiveProjectsQuery(batchSize: 0);
    }
}
