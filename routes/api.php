<?php

declare(strict_types=1);

use App\Http\Controllers\Api\FeedController;
use App\Http\Controllers\Api\ItemDetailController;
use App\Http\Controllers\Api\RepoProfileController;
use App\Http\Controllers\Api\RepositoryController;
use App\Http\Controllers\Api\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:60,1')->group(function (): void {
    Route::get('feed', FeedController::class);
    Route::get('repositories', RepositoryController::class);
    Route::get('users/{login}', UserProfileController::class);
    Route::get('repos/{owner}/{repo}', RepoProfileController::class);
    Route::get('item', ItemDetailController::class);
});
