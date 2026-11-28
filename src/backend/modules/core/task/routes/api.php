<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Orbito\Core\Task\Presentation\Task\Http\V1\Controller\TaskController;

Route::group(['prefix' => '/api/v1', 'as' => 'api.v1.', 'middleware' => 'api'], static function (): void {
    Route::group(['prefix' => '/tasks', 'as' => 'tasks.', 'controller' => TaskController::class], static function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');

        Route::prefix('/{id}')->name('task.')->whereUuid('id')->group(static function (): void {
            Route::get('/', 'show')->name('show');
            Route::put('/', 'update')->name('update');
            Route::delete('/', 'destroy')->name('destroy');
        });
    });
});
