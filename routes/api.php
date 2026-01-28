<?php

use App\Presentation\Http\Controllers\Api\V1\ImageJobController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('image-jobs', [ImageJobController::class, 'store'])
        ->middleware('throttle:image-jobs');
    Route::post('cogview-image-jobs', [ImageJobController::class, 'storeCogView'])
        ->middleware('throttle:image-jobs');
    Route::get('image-jobs', [ImageJobController::class, 'index']);
    Route::get('image-jobs/{id}', [ImageJobController::class, 'show']);
    Route::delete('image-jobs/{id}', [ImageJobController::class, 'destroy']);
});
