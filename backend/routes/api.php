<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DocumentController;
use App\Http\Controllers\Api\DocumentFileController;
use App\Http\Controllers\Api\DocumentRenewController;
use App\Http\Controllers\Api\DocumentSummaryController;
use App\Http\Controllers\Api\DocumentTrashController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    // Dibatasi 10 permintaan per menit untuk mengurangi percobaan tebak kata sandi
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('categories', CategoryController::class)->except(['show']);

    // Route statis harus didaftarkan sebelum apiResource agar tidak dianggap {document}
    Route::get('documents/summary', DocumentSummaryController::class);
    Route::get('documents/trashed', [DocumentTrashController::class, 'index']);
    Route::post('documents/{document}/restore', [DocumentTrashController::class, 'restore']);
    Route::post('documents/{document}/renew', DocumentRenewController::class);
    Route::apiResource('documents', DocumentController::class);

    // Berkas dokumen; scoped() memastikan berkas hanya ditemukan di dalam dokumen induknya
    Route::apiResource('documents.files', DocumentFileController::class)
        ->only(['store', 'show', 'destroy'])
        ->scoped();
});