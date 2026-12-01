<?php

use App\Http\Controllers\Api\InternalOfficeSettingsController;
use App\Http\Controllers\Api\InternalProfileSyncController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/internal/office-settings', InternalOfficeSettingsController::class);
Route::post('/internal/sync-profile', InternalProfileSyncController::class);
