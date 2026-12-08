<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Orbito\Shared\Search\Presentation\Search\Http\Controller\SearchController;

Route::group(['prefix' => '/api', 'as' => 'api.', 'middleware' => 'api'], static function (): void {
    Route::query('/search/{resource}', SearchController::class)->name('search');
});
