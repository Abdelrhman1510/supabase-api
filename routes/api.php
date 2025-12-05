<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Task routes with Supabase authentication
Route::middleware('supabase.auth')->group(function () {
    // User info endpoint
    Route::get('/me', [TaskController::class, 'me']);

    // Task CRUD endpoints
    Route::apiResource('tasks', TaskController::class);

    // Bonus: Signed upload URL for direct frontend upload to Supabase Storage
    Route::post('/signed-upload-url', [TaskController::class, 'signedUploadUrl']);
});
