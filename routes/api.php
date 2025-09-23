<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\DirectoryController;
use App\Http\Controllers\UploadController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/


Route::post('/login', [AuthController::class, 'login']);

// Only admins can create users
Route::middleware(['auth:sanctum'])->group(function () {
    // auth
    Route::post('/logout', [AuthController::class, 'logout']);

    // directory endpoints
    Route::get('/users', [DirectoryController::class, 'users']);
    Route::get('/positions', [DirectoryController::class, 'positions']);
    Route::get('/all-users', [DirectoryController::class, 'allUsers']);        // no pagination
    Route::get('/all-positions', [DirectoryController::class, 'allPositions']); // no pagination

    // group management
    Route::get('/groups', [GroupController::class, 'index']);
    Route::post('/groups', [GroupController::class, 'store']);

    // user management
    Route::post('/create-user', [AuthController::class, 'register']);
    Route::put('/users/{id}', [AuthController::class, 'update']); // ✅ add this
    Route::delete('/users', [AuthController::class, 'deleteUsers']);

    // uploads
    Route::apiResource('uploads', UploadController::class);
    Route::post('/upload', [UploadController::class, 'store']);
});
