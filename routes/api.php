<?php

declare(strict_types=1);

use App\Http\Controllers\Api\FeedController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('feed', FeedController::class);
});
