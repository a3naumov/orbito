<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Orbito\Core\Project\Presentation\Project\Http\V1\Controller\ProjectController;

Route::group(['prefix' => '/api/v1', 'as' => 'api.v1.', 'middleware' => 'api'], static function (): void {
    Route::group(['prefix' => '/projects', 'as' => 'projects.', 'controller' => ProjectController::class], static function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');

        Route::prefix('/{id}')->name('project.')->whereUuid('id')->group(static function (): void {
            Route::get('/', 'show')->name('show');
            Route::put('/', 'update')->name('update');
            Route::delete('/', 'destroy')->name('destroy');
        });
    });
});
