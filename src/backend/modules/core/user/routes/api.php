<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Orbito\Core\User\Presentation\User\Http\Controller\UserController;

Route::group(['prefix' => '/api', 'as' => 'api.', 'middleware' => 'api'], static function (): void {
    Route::group(['prefix' => '/users', 'as' => 'users.', 'controller' => UserController::class], static function (): void {
        Route::post('/register', 'register')->withoutMiddleware('auth:jwt')->name('register');

        Route::get('/me', 'me')->name('me');
        Route::patch('/me', 'updateMe')->name('me.update');
    });
});
